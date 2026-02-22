  <!-- Modal for Order Logs -->
  <div id="orderLogsModal" class="modal" aria-hidden="true">
      <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="logsModalHeading">
          <span class="close-button" id="closeLogsModal" role="button" aria-label="Close modal">&times;</span>
          <h2 id="logsModalHeading"><i class="fas fa-clipboard-list"></i> Order Logs</h2>
          <?php if (empty($logs)): ?>
              <div class="empty-state">
                  <i class="fas fa-inbox"></i>
                  <p>No logs available for this order.</p>
              </div>
          <?php else: ?>
              <div class="table-container">
                  <table class="order-logs-table">
                      <thead>
                          <tr>
                              <th>Date & Time</th>
                              <th>User</th>
                              <th>Activity</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php foreach ($logs as $log): ?>
                              <tr>
                                  <td><?= date('M d, Y h:i A', strtotime($log['log_time'])) ?></td>
                                  <td><?= htmlspecialchars($log['user_name']) ?></td>
                                  <td><?= htmlspecialchars($log['log_message']) ?></td>
                              </tr>
                          <?php endforeach; ?>
                      </tbody>
                  </table>
              </div>
          <?php endif; ?>
      </div>
  </div>