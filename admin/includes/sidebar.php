<?php
// This file is included in header.php, so we have access to all variables set there
// No need to duplicate variable setup or session checks

// Only set variables that are specific to the sidebar and not available in header
// All other variables ($baseUrl, $currentPage, $currentDir, $isAdmin, $isSuperAdmin) are inherited from header.php
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2>Admin Panel</h2>
    </div>
    <ul class="sidebar-menu">
        <!-- Dashboard -->
        <li class="<?= ($currentPage === 'index.php' && $currentDir === 'admin') ? 'active' : '' ?>">
            <a href="<?= $baseUrl ?>index.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <!-- Agents Management -->
        <li class="sidebar-submenu <?= ($currentDir === 'agents') ? 'open active' : '' ?>">
            <a href="#" class="submenu-toggle">
                <i class="fas fa-user-tie"></i>
                <span>Agents</span>
                <i class="fas fa-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li class="<?= ($currentPage === 'index.php') ? 'active' : '' ?>">
                    <a href="<?= $baseUrl ?>agents/index.php">
                        <i class="fas fa-list"></i>
                        <span>All Agents</span>
                    </a>
                </li>
                <li class="<?= ($currentPage === 'add.php' && $currentDir === 'agents') ? 'active' : '' ?>">
                    <a href="<?= $baseUrl ?>agents/add.php">
                        <i class='fas fa-plus-circle'></i>
                        <span>Add Agent</span>
                    </a>
                </li>
            </ul>
        </li>

        <!-- Leads Management -->
        <li class="sidebar-submenu <?= ($currentDir === 'leads') ? 'open active' : '' ?>">
            <a href="#" class="submenu-toggle">
                <i class="fas fa-address-book"></i>
                <span>Leads</span>
                <i class="fas fa-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li class="<?= ($currentPage === 'index.php' && $currentDir === 'leads') ? 'active' : '' ?>">
                    <a href="<?= $baseUrl ?>leads/index.php">
                        <i class="fas fa-list"></i>
                        <span>All Leads</span>
                    </a>
                </li>
                <li class="<?= ($currentPage === 'add.php' && $currentDir === 'leads') ? 'active' : '' ?>">
                    <a href="<?= $baseUrl ?>leads/add.php">
                        <i class='fas fa-plus-circle'></i>
                        <span>Add Lead</span>
                    </a>
                </li>
            </ul>
        </li>

        <!-- Partners Management -->
        <li class="sidebar-submenu <?= ($currentDir === 'partners') ? 'open active' : '' ?>">
            <a href="#" class="submenu-toggle">
                <i class="fas fa-building"></i>
                <span>Partners</span>
                <i class="fas fa-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li class="<?= ($currentPage === 'index.php' && $currentDir === 'partners') ? 'active' : '' ?>">
                    <a href="<?= $baseUrl ?>partners/index.php">
                        <i class="fas fa-list"></i>
                        <span>All Partners</span>
                    </a>
                </li>
                <li class="<?= ($currentPage === 'add.php' && $currentDir === 'partners') ? 'active' : '' ?>">
                    <a href="<?= $baseUrl ?>partners/add.php">
                        <i class='fas fa-plus-circle'></i>
                        <span>Add Partner</span>
                    </a>
                </li>
            </ul>
        </li>

        <!-- Products Management -->
        <li class="sidebar-submenu <?= ($currentDir === 'products') ? 'open active' : '' ?>">
            <a href="#" class="submenu-toggle">
                <i class="fas fa-box"></i>
                <span>Products</span>
                <i class="fas fa-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li class="<?= ($currentPage === 'index.php' && $currentDir === 'products') ? 'active' : '' ?>">
                    <a href="<?= $baseUrl ?>products/index.php">
                        <i class="fas fa-list"></i>
                        <span>All Products</span>
                    </a>
                </li>
                <li class="<?= ($currentPage === 'add.php' && $currentDir === 'products') ? 'active' : '' ?>">
                    <a href="<?= $baseUrl ?>products/add.php">
                        <i class='fas fa-plus-circle'></i>
                        <span>Add Product</span>
                    </a>
                </li>
            </ul>
        </li>

        <!-- Orders Management -->
        <li class="sidebar-submenu <?= ($currentDir === 'orders') ? 'open active' : '' ?>">
            <a href="#" class="submenu-toggle">
                <i class="fas fa-shopping-cart"></i>
                <span>Orders</span>
                <i class="fas fa-chevron-down submenu-icon"></i>
            </a>
            <ul class="submenu">
                <li class="<?= ($currentPage === 'index.php' && $currentDir === 'orders') ? 'active' : '' ?>">
                    <a href="<?= $baseUrl ?>orders/index.php">
                        <i class="fas fa-list"></i>
                        <span>All Orders</span>
                    </a>
                </li>
                <li class="<?= ($currentPage === 'add.php' && $currentDir === 'orders') ? 'active' : '' ?>">
                    <a href="<?= $baseUrl ?>orders/add.php">
                        <i class='fas fa-plus-circle'></i>
                        <span>Add Order</span>
                    </a>
                </li>
            </ul>
        </li>

        <!-- Reports -->
        <?php if ($isAdmin): ?>
            <li class="sidebar-submenu <?= ($currentDir === 'reports') ? 'open active' : '' ?>">
                <a href="#" class="submenu-toggle">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reports</span>
                    <i class="fas fa-chevron-down submenu-icon"></i>
                </a>
                <ul class="submenu">
                    <li class="<?= ($currentPage === 'index.php' && $currentDir === 'reports') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>reports/index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Reports Dashboard</span>
                        </a>
                    </li>
                    <li class="<?= ($currentPage === 'partners.php' && $currentDir === 'reports') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>reports/partners.php">
                            <i class="fas fa-building"></i>
                            <span>Partners Report</span>
                        </a>
                    </li>
                    <li class="<?= ($currentPage === 'agents.php' && $currentDir === 'reports') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>reports/agents.php">
                            <i class="fas fa-user-tie"></i>
                            <span>Agents Report</span>
                        </a>
                    </li>
                    <li class="<?= ($currentPage === 'leads.php' && $currentDir === 'reports') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>reports/leads.php">
                            <i class="fas fa-address-book"></i>
                            <span>Leads Report</span>
                        </a>
                    </li>
                    <li class="<?= ($currentPage === 'orders.php' && $currentDir === 'reports') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>reports/orders.php">
                            <i class="fas fa-shopping-cart"></i>
                            <span>Orders Report</span>
                        </a>
                    </li>
                </ul>
            </li>
        <?php endif; ?>

        <!-- System Management (Super Admin Only) -->
        <?php if ($isSuperAdmin): ?>
            <li class="sidebar-submenu <?= ($currentDir === 'users' || $currentDir === 'roles' || $currentDir === 'settings') ? 'open active' : '' ?>">
                <a href="#" class="submenu-toggle">
                    <i class="fas fa-cogs"></i>
                    <span>System</span>
                    <i class="fas fa-chevron-down submenu-icon"></i>
                </a>
                <ul class="submenu">
                    <li class="<?= ($currentPage === 'index.php' && $currentDir === 'users') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>users/index.php">
                            <i class="fas fa-users"></i>
                            <span>Admin Users</span>
                        </a>
                    </li>
                    <li class="<?= ($currentPage === 'add.php' && $currentDir === 'users') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>users/add.php">
                            <i class='fas fa-plus-circle'></i>
                            <span>Add User</span>
                        </a>
                    </li>
                    <li class="<?= ($currentPage === 'index.php' && $currentDir === 'roles') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>roles/index.php">
                            <i class="fas fa-user-tag"></i>
                            <span>Roles</span>
                        </a>
                    </li>
                    <li class="<?= ($currentPage === 'add.php' && $currentDir === 'roles') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>roles/add.php">
                            <i class='fas fa-plus-circle'></i>
                            <span>Add Role</span>
                        </a>
                    </li>
                    <li class="<?= ($currentPage === 'index.php' && $currentDir === 'settings') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>settings/index.php">
                            <i class="fas fa-sliders-h"></i>
                            <span>System Settings</span>
                        </a>
                    </li>
                    <li class="<?= ($currentPage === 'general.php' && $currentDir === 'settings') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>settings/general.php">
                            <i class="fas fa-cogs"></i>
                            <span>General Settings</span>
                        </a>
                    </li>
                    <li class="<?= ($currentPage === 'index.php' && $currentDir === 'activity') ? 'active' : '' ?>">
                        <a href="<?= $baseUrl ?>activity/index.php">
                            <i class="fas fa-history"></i>
                            <span>Activity Log</span>
                        </a>
                    </li>
                </ul>
            </li>
        <?php endif; ?>
    </ul>
</aside>