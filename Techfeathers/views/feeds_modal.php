<!-- FEEDS MODAL -->
<div class="modal" id="feedsModal">
    <div class="modal-content">
        <span class="close-btn" id="closeFeedsModal">&times;</span>
        <div class="modal-title">Feeds Inventory</div>
        <div class="modal-subtitle">Manage feed stock and inventory.</div>
        <div style="text-align:center; margin: 30px 0;">
            <a href="/Techfeathers/feed.php" class="open-modal-btn" style="font-size:18px;">Go to Feed Inventory Page</a>
        </div>
    </div>
</div>
<script>
    // FEEDS MODAL
    const feedsModal = document.getElementById('feedsModal');
    document.getElementById('openFeedsModal').onclick = () => {
        feedsModal.style.display = 'flex';
    };
    document.getElementById('closeFeedsModal').onclick = () => {
        feedsModal.style.display = 'none';
    };
    window.onclick = (e) => {
        if(e.target == feedsModal){
            feedsModal.style.display = 'none';
        }
    };
</script>
