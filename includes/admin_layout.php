<?php
declare(strict_types=1);

/** Shared permission-aware navigation shell for authenticated Admin pages. */
if (!function_exists('admin_render_header')) {
    function admin_render_header(array $user, string $title, string $active = '')
    {
        $role = (string) ($user['role'] ?? '');
        $roleLabels = [
            'super_admin' => 'সুপার অ্যাডমিন',
            'admin' => 'প্রশাসক',
            'editor' => 'কনটেন্ট সম্পাদক',
            'accounts' => 'হিসাব কর্মকর্তা',
            'reviewer' => 'পর্যালোচক',
        ];
        $roleLabel = $roleLabels[$role] ?? 'অনুমোদিত ব্যবহারকারী';
        $activeGroupLabel = 'সার্বিক';
        $groups = [
            ['label' => 'সার্বিক', 'items' => [
                ['ড্যাশবোর্ড', 'dashboard.php', 'dashboard.view', 'dashboard'],
                ['নোটিফিকেশন', 'notifications.php', 'dashboard.view', 'notifications'],
                ['Website Analytics', 'analytics.php', 'analytics.view', 'analytics'],
                ['ওয়েবসাইট উন্নয়ন অগ্রগতি', 'development-progress.php', 'development.progress.view', 'development-progress'],
                ['Central Workflow', 'workflow.php', 'workflow.view', 'workflow'],
            ]],
            ['label' => 'প্রতিষ্ঠান', 'items' => [
                ['সদস্য', 'members.php', 'content.manage', 'members'],
                ['স্বেচ্ছাসেবক', 'volunteers.php', 'content.manage', 'volunteers'],
                ['সাংগঠনিক কাঠামো', 'organization.php', 'content.manage', 'organization'],
                ['জনকল্যাণ', 'community-data.php', 'community.view', 'community'],
                ['জাতীয় এলাকার ডেটা যাচাই', 'locality-import.php', 'community.import', 'locality-import'],
                ['প্রতিষ্ঠাতা তথ্যের উৎস', 'founder-sources.php', 'founder.sources.manage|founder.sources.review', 'founder-sources'],
            ]],
            ['label' => 'কনটেন্ট', 'items' => [
                ['সংবাদ', 'news.php', 'content.manage', 'news'],
                ['কার্যক্রম', 'activities.php', 'content.manage', 'activities'],
                ['প্রকল্প ও তহবিল', 'campaigns.php', 'content.manage', 'campaigns'],
                ['নোটিশ', 'notices.php', 'content.manage', 'notices'],
                ['ওয়েব পেজ', 'pages.php', 'content.manage', 'pages'],
                ['মিডিয়া', 'gallery.php', 'content.manage', 'gallery'],
            ]],
            ['label' => 'অর্থ ও হিসাব', 'items' => [
                ['আর্থিক ব্যবস্থাপনা', 'finance.php', 'finance.view', 'finance'],
                ['পেমেন্ট যাচাই', 'donation-payments.php', 'donation.review', 'donations'],
                ['আর্থিক রিপোর্ট', 'finance-report.php', 'finance.view', 'finance-report'],
                ['হিসাব মিল', 'finance-reconciliation.php', 'finance.view', 'reconciliation'],
                ['হিসাব সংশোধন', 'finance-adjustments.php', 'finance.adjustment.request|finance.adjustment.review', 'adjustments'],
                ['হিসাবের খাত', 'accounts.php', 'finance.account.manage', 'accounts'],
                ['ভাউচার ও জার্নাল', 'vouchers.php', 'finance.journal.create|finance.journal.review', 'vouchers'],
                ['ট্রায়াল ব্যালেন্স', 'trial-balance.php', 'finance.trial_balance', 'trial-balance'],
            ]],
            ['label' => 'নিয়ন্ত্রণ', 'items' => [
                ['যোগাযোগ বার্তা', 'contact-messages.php', 'contact.manage', 'contacts'],
                ['অডিট লগ', 'audit-logs.php', 'audit.view', 'audit'],
                ['অডিট যাচাই', 'audit-integrity.php', 'audit.view', 'audit-integrity'],
                ['অ্যাডমিন অ্যাকাউন্ট', 'users.php', 'admin_users.manage', 'users'],
                ['ডেটাবেজ আপডেট', 'database-update.php', 'database.manage', 'database'],
                ['Database Preflight', 'database-preflight.php', 'database.manage', 'database-preflight'],
                ['সিস্টেম স্বাস্থ্য', 'system-health.php', 'system.health.view', 'system-health'],
                ['Backup ও Restore', 'backup-operations.php', 'backup.manage', 'backup-operations'],
                ['ওয়েবসাইট সেটিংস', 'site-settings.php', 'website.settings.manage', 'site-settings'],
                ['Header / Footer Menu', 'site-menu.php', 'website.navigation.manage', 'site-menu'],
                ['Homepage Builder', 'homepage-builder.php', 'homepage.content.manage|homepage.content.approve|homepage.content.publish', 'homepage-builder'],
                ['SEO সেটিংস', 'seo-settings.php', 'website.seo.manage', 'seo-settings'],
            ]],
        ];

        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                if ($active !== '' && $active === $item[3]) { $activeGroupLabel = $group['label']; break 2; }
            }
        }

        echo '<link rel="stylesheet" href="../assets/css/admin-design-system.css?v=20261214-brand2">';
        echo '<link rel="stylesheet" href="../assets/css/admin-header-refinement.css?v=20261214-brand2">';
        echo '<script defer src="../assets/js/admin-ui.js?v=20261213-admin-rebuild3"></script>';
        echo '<a class="admin-skip-link" href="#admin-main-content">মূল কনটেন্টে যান</a>';
        echo '<header class="admin-shell-header"><div class="wrap admin-header-top top">';
        echo '<a class="admin-brand" href="dashboard.php" aria-label="মাদকমুক্ত ফাউন্ডেশন ড্যাশবোর্ড">';
        echo '<span class="admin-brand-mark"><img src="../assets/images/foundation-mark.svg?v=20261214-brand2" width="48" height="48" alt="মাদকমুক্ত ফাউন্ডেশন লোগো"></span>';
        echo '<span class="admin-brand-copy"><strong class="brand">মা.সু ফাউন্ডেশন</strong><small class="sub">সুস্থ সমাজ, মাদকমুক্ত আগামী</small></span></a>';
        echo '<div class="admin-header-context"><span><b>' . admin_escape($activeGroupLabel) . '</b><i aria-hidden="true">/</i> বর্তমান পেজ</span><strong>' . admin_escape($title) . '</strong></div>';
        $unreadNotificationCount = 0;
        try {
            $notificationTable = admin_pdo()->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'admin_notifications'")->fetchColumn();
            if ((int) $notificationTable > 0) {
                $notificationCountStmt = admin_pdo()->prepare('SELECT COUNT(*) FROM admin_notifications WHERE recipient_admin_id = ? AND read_at IS NULL');
                $notificationCountStmt->execute([(int) ($user['id'] ?? 0)]);
                $unreadNotificationCount = (int) $notificationCountStmt->fetchColumn();
            }
        } catch (Throwable $notificationError) {
            error_log('Admin header notification count unavailable: ' . $notificationError->getMessage());
        }
        echo '<div class="admin-header-actions"><a class="admin-notification-link" href="notifications.php" aria-label="নোটিফিকেশন, অপঠিত ' . $unreadNotificationCount . '"><span class="admin-header-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span><small>নোটিফিকেশন</small>' . ($unreadNotificationCount > 0 ? '<b>' . ($unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount) . '</b>' : '') . '</a><a class="admin-site-link" href="../index.php" target="_blank" rel="noopener noreferrer"><span class="admin-header-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M14 4h6v6M20 4l-9 9"/><path d="M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6"/></svg></span> সাইট দেখুন</a><button class="admin-menu-toggle" type="button" aria-label="প্রশাসনিক মেনু খুলুন" aria-controls="admin-module-nav-list" aria-expanded="false"><span class="admin-header-icon admin-menu-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M4 6h16M4 12h16M4 18h16"/></svg></span><span>মেনু</span></button><div class="admin-user-chip"><span class="admin-user-avatar" aria-hidden="true">মা</span><span class="admin-user-copy"><strong>' . admin_escape((string) ($user['name'] ?? 'অ্যাডমিন')) . '</strong><small>' . admin_escape($roleLabel) . '</small></span></div><a class="admin-account-link" href="account.php">অ্যাকাউন্ট</a>';
        echo '</div></div>';
        echo '<nav id="admin-module-nav-list" class="admin-module-nav" aria-label="প্রশাসনিক মডিউল"><div class="wrap admin-nav-inner">';
        foreach ($groups as $group) {
            $visible = [];
            foreach ($group['items'] as $item) {
                $permissions = explode('|', $item[2]);
                foreach ($permissions as $permission) {
                    if (admin_role_can($role, $permission)) { $visible[] = $item; break; }
                }
            }
            if (!$visible) continue;
            echo '<div class="admin-nav-group"><span class="admin-nav-label">' . admin_escape($group['label']) . '</span>';
            foreach ($visible as $item) {
                $isActive = $active === $item[3];
                echo '<a href="' . admin_escape($item[1]) . '"' . ($isActive ? ' aria-current="page" class="is-active"' : '') . '>' . admin_escape($item[0]) . '</a>';
            }
            echo '</div>';
        }
        echo '</div></nav></header>';
    }
}
