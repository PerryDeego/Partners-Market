 <div id="editLeadModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="editLeadModalTitle" aria-hidden="true">
     <div class="modal-content">
         <button id="closeEditModal" class="close" aria-label="Close Edit Lead Modal">&times;</button>
         <h2 id="editLeadModalTitle">Edit Lead</h2>
         <form method="post" action="edit-lead.php" id="editLeadForm">
             <input type="hidden" name="lead_id" id="modalLeadId" />

             <label for="modalCustomerName">Customer Name</label>
             <input type="text" name="customer_name" id="modalCustomerName" required />

             <label for="modalCustomerEmail">Customer Email</label>
             <input type="email" name="customer_email" id="modalCustomerEmail" readonly />

             <label for="modalCustomerPhone">Customer Phone</label>
             <input type="tel" name="customer_phone" id="modalCustomerPhone" required />

             <label for="modalProductId">Product Interested</label>
             <select name="product_id" id="modalProductId" required>
                 <option value="">-- Select Product --</option>
                 <?php foreach ($products as $product): ?>
                     <option value="<?= $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></option>
                 <?php endforeach; ?>
             </select>

             <label for="modalStatus">Status</label>
             <select name="status" id="modalStatus" required>
                 <?php foreach ($statuses as $statusOption): ?>
                     <option value="<?= htmlspecialchars($statusOption) ?>"><?= htmlspecialchars($statusOption) ?></option>
                 <?php endforeach; ?>
             </select>
             <div class="action-btn">
                 <button type="submit" class="btn btn-save">Save Changes</button>
                 <button type="button" id="cancelEditModal" class="btn btn-secondary">Cancel</button>
             </div>
         </form>
     </div>
 </div>