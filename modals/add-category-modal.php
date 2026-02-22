 <!-- Category Modal HTML - add-category-modal -->
    <div id="categoryModal" class="category-modal">
        <div class="category-modal-content">
            <div class="category-modal-header">
                <h3><i class="fas fa-folder-plus"></i> Add New Category</h3>
                <span class="category-close-btn">&times;</span>
            </div>
            <div class="category-modal-body">
                <form id="categoryForm" method="post" action="add-category.php">
                    <div class="category-form-group">
                        <label for="category_name">
                            <i class="fas fa-tag"></i> Category Name
                        </label>
                        <input type="text" id="category_name" name="category_name" required>
                    </div>
                    <div class="category-form-group">
                        <label for="category_description">
                            <i class="fas fa-align-left"></i> Description
                        </label>
                        <textarea id="category_description" name="category_description"></textarea>
                    </div>
                    <div class="category-form-actions">
                        <button type="submit" class="btn category-btn-primary">
                            <i class="fas fa-save"></i> Save Category
                        </button>
                        <button type="button" class="btn category-btn-secondary category-cancel-btn">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>