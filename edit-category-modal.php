<!-- edit-category-modal.php -->
<div id="categoryEditModal" class="category-modal">
    <div class="category-modal-content">
        <div class="category-modal-header">
            <h3><i class="fas fa-edit"></i> Edit Category</h3>
            <span class="category-edit-close-btn">&times;</span>
        </div>
        <div class="category-modal-body">
            <form id="categoryEditForm" method="post" action="edit-category.php">
                <input type="hidden" id="edit_category_id" name="category_id">
                <div class="category-form-group">
                    <label for="edit_category_name">
                        <i class="fas fa-tag"></i> Category Name
                    </label>
                    <input type="text" id="edit_category_name" name="category_name" required>
                </div>
                <div class="category-form-group">
                    <label for="edit_category_description">
                        <i class="fas fa-align-left"></i> Description
                    </label>
                    <textarea id="edit_category_description" name="category_description"></textarea>
                </div>
                <div class="category-form-actions">
                    <button type="submit" class="btn category-btn-primary">
                        <i class="fas fa-save"></i> Update Category
                    </button>
                    <button type="button" class="btn category-btn-secondary category-edit-cancel-btn">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
            <div id="editLoadingIndicator" style="display: none; text-align: center; padding: 10px;">
                <i class="fas fa-spinner fa-spin"></i> Updating...
            </div>
        </div>
    </div>
</div>