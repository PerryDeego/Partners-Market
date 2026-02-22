<!-- Edit Agent Modal -->
<div id="editAgentModal" class="modal" aria-hidden="true" aria-labelledby="modalTitle">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Edit Agent</h2>
            <button type="button" id="closeEditModal" class="close" aria-label="Close modal">&times;</button>
        </div>
        <form id="editAgentForm" method="post" action="edit-agent.php">
            <input type="hidden" id="modalAgentId" name="agent_id" />
            
            <div class="form-group">
                <label for="modalAgentName">Agent Name *</label>
                <input type="text" id="modalAgentName" name="name" required class="form-control" />
            </div>
            
            <div class="form-group">
                <label for="modalAgentEmail">Email</label>
                <input type="email" id="modalAgentEmail" name="email" class="form-control" />
            </div>
            
            <div class="form-group">
                <label for="modalAgentPhone">Phone</label>
                <input type="tel" id="modalAgentPhone" name="phone" class="form-control" />
            </div>
            
            <div class="form-group">
                <label for="modalAgentWhatsApp">WhatsApp Number</label>
                <input type="tel" id="modalAgentWhatsApp" name="whatsapp_number" class="form-control" />
            </div>
            
            <div class="form-group">
                <label for="modalAgentMessagingTool">Messaging Tool</label>
                <select id="modalAgentMessagingTool" name="messaging_tool" class="form-control">
                    <option value="">-- Select Tool --</option>
                    <option value="WhatsApp">WhatsApp</option>
                    <option value="Telegram">Telegram</option>
                    <option value="SMS">SMS</option>
                    <option value="Email">Email</option>
                </select>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-save">Save Changes</button>
                <button type="button" id="cancelEditModal" class="btn-secondary">Cancel</button>
            </div>
        </form>
    </div>
</div>