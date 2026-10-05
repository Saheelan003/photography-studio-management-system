// Shared navigation for the standalone Profile page.
function renderAdminNav(active) {
  const nav = document.getElementById("admin-nav");
  if (!nav) return;
  nav.innerHTML = `
    <a href="index.php" class="${active === "explore" ? "active" : ""}">Explore</a>
    <a href="dashboard.php" class="${active === "dashboard" ? "active" : ""}">Dashboard</a>
    <div class="nav-group-title">Management</div>
    <a href="packages/index.php">Photoshoot Packages</a>
    <a href="customers/index.php">All Customers</a>
    <a href="bookings/index.php">All Bookings</a>
    <a href="finance/enquiries/index.php">Enquiries</a>
    <a href="finance/billing/index.php">Billing / Invoices</a>
    <a href="inventory/index.php">Equipment</a>
    <a href="inventory/history.php">Allocation History</a>
    <a href="profile.html" class="${active === "profile" ? "active" : ""}">My Profile</a>`;
}
