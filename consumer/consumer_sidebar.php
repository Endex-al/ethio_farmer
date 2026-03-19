<?php
/**
 * Modern Consumer Sidebar
 * Path: consumer/consumer_sidebar.php
 */
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside style="
    width: 280px; 
    background: #1e293b; 
    color: white; 
    height: 100vh; 
    position: fixed; 
    top: 0; 
    left: 0; 
    display: flex; 
    flex-direction: column;
    padding: 20px;
    box-sizing: border-box;
    z-index: 1000;
">
    <div style="padding: 20px 0; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px;">
        <h2 style="color: #10b981; margin: 0; font-size: 1.5rem;">
            <i class="fa-solid fa-leaf"></i> EthioFarmer
        </h2>
        <small style="color: #94a3b8;">Consumer Portal</small>
    </div>

    <nav style="flex: 1;">
        <ul style="list-style: none; padding: 0; margin: 0;">
            <li style="margin-bottom: 10px;">
                <a href="dashboard.php" style="
                    display: flex; 
                    align-items: center; 
                    gap: 12px; 
                    padding: 12px 15px; 
                    text-decoration: none; 
                    color: <?php echo ($current_page == 'dashboard.php') ? '#fff' : '#94a3b8'; ?>;
                    background: <?php echo ($current_page == 'dashboard.php') ? '#10b981' : 'transparent'; ?>;
                    border-radius: 10px;
                    transition: 0.3s;
                ">
                    <i class="fa-solid fa-shop"></i> Marketplace
                </a>
            </li>

            <li style="margin-bottom: 10px;">
                <a href="cart.php" style="
                    display: flex; 
                    align-items: center; 
                    gap: 12px; 
                    padding: 12px 15px; 
                    text-decoration: none; 
                    color: <?php echo ($current_page == 'cart.php') ? '#fff' : '#94a3b8'; ?>;
                    background: <?php echo ($current_page == 'cart.php') ? '#10b981' : 'transparent'; ?>;
                    border-radius: 10px;
                    transition: 0.3s;
                ">
                    <i class="fa-solid fa-basket-shopping"></i> My Basket
                </a>
            </li>

            <li style="margin-bottom: 10px;">
                <a href="my_orders.php" style="
                    display: flex; 
                    align-items: center; 
                    gap: 12px; 
                    padding: 12px 15px; 
                    text-decoration: none; 
                    color: <?php echo ($current_page == 'my_orders.php') ? '#fff' : '#94a3b8'; ?>;
                    background: <?php echo ($current_page == 'my_orders.php') ? '#10b981' : 'transparent'; ?>;
                    border-radius: 10px;
                    transition: 0.3s;
                ">
                    <i class="fa-solid fa-box-open"></i> My Orders
                </a>
            </li>

            <li style="margin-bottom: 10px;">
                <a href="chat.php" style="
                    display: flex; 
                    align-items: center; 
                    gap: 12px; 
                    padding: 12px 15px; 
                    text-decoration: none; 
                    color: <?php echo ($current_page == 'chat.php') ? '#fff' : '#94a3b8'; ?>;
                    background: <?php echo ($current_page == 'chat.php') ? '#10b981' : 'transparent'; ?>;
                    border-radius: 10px;
                    transition: 0.3s;
                ">
                    <i class="fa-solid fa-comment-dots"></i> Messages
                </a>
            </li>

            <li style="margin-bottom: 10px;">
                <a href="settings.php" style="
                    display: flex; 
                    align-items: center; 
                    gap: 12px; 
                    padding: 12px 15px; 
                    text-decoration: none; 
                    color: <?php echo ($current_page == 'settings.php') ? '#fff' : '#94a3b8'; ?>;
                    background: <?php echo ($current_page == 'settings.php') ? '#10b981' : 'transparent'; ?>;
                    border-radius: 10px;
                    transition: 0.3s;
                ">
                    <i class="fa-solid fa-gear"></i> Settings
                </a>
            </li>
        </ul>
    </nav>

    <div style="border-top: 1px solid rgba(255,255,255,0.1); padding-top: 15px;">
        <a href="../logout.php" style="
            display: flex; 
            align-items: center; 
            gap: 12px; 
            padding: 12px 15px; 
            text-decoration: none; 
            color: #ef4444;
            border-radius: 10px;
            transition: 0.3s;
            font-weight: 600;
        ">
            <i class="fa-solid fa-sign-out-alt"></i> Logout
        </a>
    </div>
</aside>