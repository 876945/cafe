  </main>
</div>

<script>
// Poll every 8s for new prepaid (eSewa) orders so the sidebar badge / banner
// keeps blinking in real time even if the admin doesn't refresh the page.
function pollNewPrepaid(){
  fetch('/admin/get_alert.php').then(r => r.json()).then(data => {
    const banner = document.getElementById('newPrepaidBanner');
    const navBadge = document.getElementById('navBadge');
    if (data.count > 0){
      if (navBadge){ navBadge.textContent = data.count; navBadge.style.display = 'flex'; }
      if (banner){
        banner.style.display = 'flex';
        banner.querySelector('.banner-text').textContent =
          data.count + ' new prepaid order' + (data.count > 1 ? 's' : '') + ' just came in — review now!';
      }
    } else {
      if (navBadge) navBadge.style.display = 'none';
      if (banner) banner.style.display = 'none';
    }
  }).catch(()=>{});
}
setInterval(pollNewPrepaid, 8000);

// mobile sidebar toggle
const toggleBtn = document.getElementById('sidebarToggle');
if (toggleBtn){
  toggleBtn.addEventListener('click', () => {
    document.getElementById('adminSidebar').classList.toggle('open');
  });
}
</script>
</body>
</html>
