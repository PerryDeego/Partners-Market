<!-- Filters and Search -->
    <div class="filters-section">
        <div class="filters-header">
            <h3>Filters</h3>
            <button id="toggleFilters" class="btn btn-toggle">
                <i class="fas fa-chevron-up"></i>
            </button>
        </div>

        <div id="filtersContent" class="filters-content">
            <form method="get" action="index.php" class="filters-form">
                <div class="form-group">
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" placeholder="Search by name, email, or phone..." value="<?= htmlspecialchars($search) ?>">
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                    </select>
                </div>

                <div class="form-group">
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Active Filters Display -->
        <?php if (!empty($search) || !empty($status)): ?>
            <div class="active-filters">
                <span class="active-filters-label">Active Filters:</span>
                <?php if (!empty($search)): ?>
                    <span class="active-filter">
                        Search: <?= htmlspecialchars($search) ?>
                        <a href="index.php?status=<?= urlencode($status) ?>" class="remove-filter">
                            <i class="fas fa-times"></i>
                        </a>
                    </span>
                <?php endif; ?>
                <?php if (!empty($status)): ?>
                    <span class="active-filter">
                        Status: <?= ucfirst($status) ?>
                        <a href="index.php?search=<?= urlencode($search) ?>" class="remove-filter">
                            <i class="fas fa-times"></i>
                        </a>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>