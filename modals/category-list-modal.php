<!-- category-list-modal.php -->
<div id="categoryListModal" class="category-modal">
    <div class="category-modal-content">
        <div class="category-modal-header">
            <h3><i class="fas fa-list"></i> Manage Categories</h3>
            <span class="category-list-close-btn">&times;</span>
        </div>
        <div class="category-modal-body">
            <!-- Success Message Container (Hidden by default) -->
            <div id="categorySuccessMessage" class="category-success-message" style="display: none;">
                <i class="fas fa-check-circle"></i>
                <span id="categorySuccessText"></span>
                <button class="category-close-success-btn">&times;</button>
            </div>
            
            <!-- List View (Default) -->
            <div id="categoryListView">
                <div class="category-list-header">
                    <h4 class="category-list-title">
                        <i class="fas fa-folder-open"></i> Your Categories
                    </h4>
                    <button class="btn category-btn-small category-btn-primary" id="addNewCategoryBtn">
                        <i class="fas fa-plus"></i> Add New
                    </button>
                </div>
                <div id="categoryListContainer">
                    <div class="category-loading">
                        <i class="fas fa-spinner fa-spin"></i> Loading categories...
                    </div>
                </div>
            </div>
            
            <!-- Add/Edit Form View (Hidden by default) -->
            <div id="categoryFormView" style="display: none;">
                <form id="categoryForm" method="post">
                    <input type="hidden" id="category_id" name="category_id">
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
                        <button type="submit" class="btn category-btn-primary" id="saveCategoryBtn">
                            <i class="fas fa-save"></i> Save Category
                        </button>
                        <button type="button" class="btn category-btn-secondary" id="cancelFormBtn">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
                <div id="formLoadingIndicator" style="display: none; text-align: center; padding: 10px;">
                    <i class="fas fa-spinner fa-spin"></i> Saving...
                </div>
            </div>
            
            <!-- Delete Confirmation View (Hidden by default) -->
            <div id="categoryDeleteView" style="display: none;">
                <div class="category-delete-confirmation">
                    <p>Are you sure you want to delete the category "<span id="deleteCategoryName"></span>"?</p>
                    <p class="warning-text">This action cannot be undone.</p>
                </div>
                <div class="category-form-actions">
                    <button type="button" class="btn category-btn-primary delete-confirm" id="confirmDeleteBtn">
                        <i class="fas fa-trash"></i> Yes, Delete Category
                    </button>
                    <button type="button" class="btn category-btn-secondary" id="cancelDeleteBtn">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
                <div id="deleteLoadingIndicator" style="display: none; text-align: center; padding: 10px;">
                    <i class="fas fa-spinner fa-spin"></i> Deleting...
                </div>
            </div>
        </div>
    </div>
</div>