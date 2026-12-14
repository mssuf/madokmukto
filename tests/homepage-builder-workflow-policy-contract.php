<?php
declare(strict_types=1);
require __DIR__ . '/../includes/homepage_builder.php';

function assert_policy(bool $condition, string $label): void
{
    if (!$condition) throw new RuntimeException('Homepage workflow policy failed: ' . $label);
}

$draftByA = ['status' => 'draft', 'created_by' => 10];
assert_policy(madokmukto_homepage_revision_can_be_approved_by($draftByA, 20), 'another admin can approve a draft');
assert_policy(!madokmukto_homepage_revision_can_be_approved_by($draftByA, 10), 'creator cannot approve own draft');
assert_policy(!madokmukto_homepage_revision_can_be_approved_by(['status' => 'approved', 'created_by' => 10], 20), 'only draft can be approved');
assert_policy(!madokmukto_homepage_revision_can_be_approved_by(['status' => 'draft'], 20), 'missing creator identity is denied');

$approvedByB = ['status' => 'approved', 'created_by' => 10, 'approved_by' => 20];
assert_policy(madokmukto_homepage_revision_can_be_published_by($approvedByB, 30), 'a different publisher can publish');
assert_policy(!madokmukto_homepage_revision_can_be_published_by($approvedByB, 20), 'approver cannot publish own approval');
assert_policy(!madokmukto_homepage_revision_can_be_published_by(['status' => 'draft', 'approved_by' => 20], 30), 'draft cannot be published');
assert_policy(!madokmukto_homepage_revision_can_be_published_by(['status' => 'approved'], 30), 'missing approver identity is denied');

assert_policy(madokmukto_homepage_revision_can_be_rolled_back(['status' => 'published']), 'published revision can seed rollback draft');
assert_policy(!madokmukto_homepage_revision_can_be_rolled_back(['status' => 'approved']), 'unpublished revision cannot seed rollback');
assert_policy(!madokmukto_homepage_revision_can_be_rolled_back([]), 'missing status is denied');

echo "PASS: Homepage Builder maker-checker approval, publication separation and rollback source policies\n";
