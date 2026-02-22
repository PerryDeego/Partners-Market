<!-- Modal for Order Status History -->
<div id="statusHistoryModal" class="modal" aria-hidden="true">
  <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="historyModalHeading">
    <span class="close-button" id="closeHistoryModal" role="button" aria-label="Close modal">&times;</span>
    <h2 id="historyModalHeading"><i class="fas fa-history"></i> Order Status History</h2>
    <?php if (empty($history)): ?>
      <div class="empty-state">
        <i class="fas fa-inbox"></i>
        <p>No status history available for this order.</p>
      </div>
    <?php else: ?>
      <div class="table-container">
        <table class="status-history-table">
          <thead>
            <tr>
              <th>Status</th>
              <th>Date & Time</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($history as $entry): ?>
              <tr>
                <td><?= formatStatusBadge($entry['status']) ?></td>
                <td><?= date('M d, Y h:i A', strtotime($entry['changed_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>