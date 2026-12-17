<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$helper = file_get_contents($root . '/includes/locality_hierarchy.php');
$migration = file_get_contents($root . '/database/migrations/034_locality_thana_types.sql');
$admin = file_get_contents($root . '/admin/community-data.php');
$options = file_get_contents($root . '/locality-options.php');
$submit = file_get_contents($root . '/community-submit.php');
foreach (['thana','metropolitan_thana'] as $type) {
    if (strpos($migration, $type) === false || strpos($helper, "'" . $type . "'") === false) {
        fwrite(STDERR, "FAIL: locality type missing: {$type}\n"); exit(1);
    }
}
if (strpos($admin, 'includes/locality_hierarchy.php') === false
    || strpos($admin, 'madokmukto_locality_parent_types()') === false
    || strpos($admin, "'thana','metropolitan_thana'") === false) {
    fwrite(STDERR, "FAIL: Admin is not wired to shared hierarchy.\n"); exit(1);
}
if (strpos($options, "'thana','metropolitan_thana'") === false
    || strpos($submit, "'thana','metropolitan_thana'") === false) {
    fwrite(STDERR, "FAIL: public selector/submission type support missing.\n"); exit(1);
}
require $root . '/includes/locality_hierarchy.php';
$valid = [['district','division'],['thana','district'],['metropolitan_thana','city_corporation'],['ward','thana'],['ward','metropolitan_thana'],['neighbourhood','metropolitan_thana'],['village','mouza'],['mouza','ward']];
foreach ($valid as $edge) if (!madokmukto_locality_parent_allowed($edge[0],$edge[1])) { fwrite(STDERR,"FAIL: valid edge rejected.\n"); exit(1); }
$invalid = [['thana','upazila'],['metropolitan_thana','district'],['ward','division'],['village','city_corporation'],['mouza','metropolitan_thana']];
foreach ($invalid as $edge) if (madokmukto_locality_parent_allowed($edge[0],$edge[1])) { fwrite(STDERR,"FAIL: invalid edge accepted.\n"); exit(1); }
echo "PASS: locality migration and shared hierarchy contract.\n";
