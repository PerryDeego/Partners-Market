<div id="editOrderModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="editOrderModalTitle" aria-hidden="true">
    <div class="modal-content">
        <button id="closeEditModal" class="close" aria-label="Close Edit Order Modal">&times;</button>
        <h2 id="editOrderModalTitle">Edit Order</h2>
        <form method="post" action="edit-order.php" id="editOrderForm" autocomplete="off">
            <input type="hidden" name="order_id" id="modalOrderId" />
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>" />

            <label for="modalOrderReference">Order Reference</label>
            <input type="text" name="order_reference" id="modalOrderReference" required aria-required="true" />

            <label for="modalStatus">Status</label>
            <select name="status" id="modalStatus" required aria-required="true">
                <?php foreach ($statuses as $statusOption): ?>
                    <option value="<?= htmlspecialchars($statusOption) ?>"><?= htmlspecialchars($statusOption) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="modalEstimatedDelivery">Estimated Delivery (YYYY-MM-DD)</label>
            <input type="date" name="estimated_delivery" id="modalEstimatedDelivery" autocomplete="off" />

            <label for="modalProductId">Product</label>
            <select id="modalProductId" disabled aria-disabled="true" aria-describedby="productHelp">
                <option value="">-- Select Product --</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= (int)$product['id'] ?>"><?= htmlspecialchars($product['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <small id="productHelp" class="form-text">Product cannot be changed.</small>
            <input type="hidden" name="product_id" id="modalProductIdHidden" />

            <label for="modalQuantity">Quantity *</label>
            <input type="number" id="modalQuantity" name="quantity" min="1" step="1" required aria-required="true"
                value="<?= htmlspecialchars($_POST['quantity'] ?? '1') ?>" autocomplete="off" />

            <div class="action-btn">
                <button type="submit" class="btn btn-save">Save Changes</button>
                <button type="button" id="cancelEditModal" class="btn btn-secondary">Cancel</button>
            </div>

        </form>
    </div>
</div>