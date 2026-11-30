<?php
/** 作者：林子媛 | 学号：2410936 | 将仓库中的交付文件登记到站内作业目录。 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);
require __DIR__ . '/../app/common/bootstrap.php';

use Fourward\team\models\CourseworkFile;

$mode = $argv[1] ?? '';
if (!(($mode === '--check' && $argc === 2) || ($mode === '--admin' && $argc === 3))) {
  fwrite(STDERR, "Usage: php scripts/publish-bundled-coursework.php --check | --admin USERNAME\n");
  exit(2);
}

$members = [
  'lin-ziyuan' => '2410936_林子媛',
  'yan-yuanyu' => '2413682_严苑毓',
  'ma-yuxiang' => '2410933_马禹翔',
  'han-yuchen' => '2410673_韩羽宸',
];
$mimeTypes = [
  'pdf' => ['application/pdf'],
  'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
  'zip' => ['application/zip', 'application/x-zip-compressed'],
  'mp4' => ['video/mp4'],
];
$dataRoot = realpath(PROJECT_ROOT . '/data');
$labels = require PROJECT_ROOT . '/config/coursework.php';

$slots = [];
foreach ($labels['team'] as $number => $title) {
  $extension = [6 => 'pptx', 7 => 'mp4'][$number] ?? 'pdf';
  $slots[] = ['team', $number, $title, "team/FOURWARD_{$title}(2410936_2413682_2410933_2410673).{$extension}", $extension];
}
foreach ($members as $slug => $identity) {
  $directory = CourseworkFile::storageDirectory($slug);
  foreach ($labels['personal'] as $number => $title) {
    $slots[] = [$slug, $number, $title, "{$directory}/作业{$number}({$identity}).zip", 'zip'];
  }
}

try {
  if ($dataRoot === false) throw new RuntimeException('Data directory is missing.');
  $files = [];
  $missing = 0;
  $finfo = new finfo(FILEINFO_MIME_TYPE);
  foreach ($slots as [$owner, $number, $title, $relative, $extension]) {
    $expected = $dataRoot . '/' . $relative;
    if (!file_exists($expected)) {
      echo "MISSING {$relative}\n";
      ++$missing;
      continue;
    }
    if (realpath($expected) !== $expected || !is_file($expected) || !is_readable($expected)) {
      throw new RuntimeException("Not a readable bundled file: {$relative}");
    }
    $size = filesize($expected);
    $mime = $finfo->file($expected);
    $sha = hash_file('sha256', $expected);
    if (!$size || $size > CourseworkFile::MAX_BYTES || !$sha || !in_array($mime, $mimeTypes[$extension], true)) {
      throw new RuntimeException("Bundled file type or size is invalid: {$relative}");
    }
    if ($extension === 'pptx' || $extension === 'zip') {
      $zip = new ZipArchive();
      if ($zip->open($expected, ZipArchive::CHECKCONS | ZipArchive::RDONLY) !== true) {
        throw new RuntimeException("Cannot open archive: {$relative}");
      }
      $valid = $extension === 'zip' || ($zip->locateName('[Content_Types].xml') !== false && $zip->locateName('ppt/presentation.xml') !== false);
      $zip->close();
      if (!$valid) throw new RuntimeException("Not a PowerPoint file: {$relative}");
    }
    $files[] = [$owner, $number, $title, basename($relative), $relative, $mime, $size, $sha];
    echo "AVAILABLE {$relative}\n";
  }
  if ($mode === '--check') {
    printf("Checked %d bundled files; %d missing. No database changes.\n", count($files), $missing);
    exit($missing > 0 ? 1 : 0);
  }

  $db = database();
  $admin = $db->prepare("SELECT id FROM users WHERE username=? AND role='admin'");
  $admin->execute([$argv[2]]);
  $adminId = $admin->fetchColumn();
  if ($adminId === false) throw new RuntimeException('The named administrator account does not exist.');

  $lock = $db->query("SELECT GET_LOCK(CONCAT('fourward-coursework-', SHA1(DATABASE())), 5)")->fetchColumn();
  if ((int) $lock !== 1) throw new RuntimeException('Another bundled coursework import is running.');
  try {
    $db->beginTransaction();
    $existing = $db->prepare('SELECT id FROM coursework_files WHERE owner_slug=? AND assignment_no=? LIMIT 1');
    $insert = $db->prepare("INSERT INTO coursework_files (owner_slug, assignment_no, title, original_name, stored_name, mime_type, file_size, sha256, uploaded_by, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', UTC_TIMESTAMP())");
    $published = 0;
    foreach ($files as $file) {
      $existing->execute([$file[0], $file[1]]);
      if ($existing->fetchColumn() !== false) continue;
      $insert->execute([...$file, $adminId]);
      ++$published;
    }
    $db->commit();
  } finally {
    if ($db->inTransaction()) $db->rollBack();
    $db->query("SELECT RELEASE_LOCK(CONCAT('fourward-coursework-', SHA1(DATABASE())))");
  }
  printf("Published %d files; kept %d existing slots; %d missing.\n", $published, count($files) - $published, $missing);
} catch (Throwable $error) {
  fwrite(STDERR, $error->getMessage() . "\n");
  exit(1);
}
