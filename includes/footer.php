</div> 
<!-- ALTERNATIF 3: MINIMALIST TANGERINE -->
<footer style="
    margin-top: 90px; 
    padding: 40px 15px; 
    background: #ffffff; 
    border-top: 1px dashed #e2e8f0; 
    text-align: center;
">
    <div style="max-width: 600px; margin: 0 auto;">
        
        <span style="font-size: 11px; background: #fff7ed; color: #10f808; padding: 3px 12px; border-radius: 50px; font-weight: 500; border: 1px solid #ffedd5;">
            Online Mode
        </span>
        
        <h4 style="margin: 15px 0 8px 0; color: #1e293b; font-size: 14px; font-weight: 600; letter-spacing: 1px;">
            KASIR MAJU JAYA
        </h4>
        
        <p style="margin: 0; color: #94a3b8; font-size: 12px;">
            created by <strong>Rio Putra</strong> &copy; <?= date('Y'); ?>
        </p>

    </div>
</footer>

<script>
    // Logika alert menggunakan metode modern (Fade Out)
    window.addEventListener('DOMContentLoaded', () => {
        const alerts = document.getElementsByClassName('error-alert');
        Array.from(alerts).forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alert.parentNode.removeChild(alert), 500);
            }, 3000);
        });
    });
</script>

</body>
</html>