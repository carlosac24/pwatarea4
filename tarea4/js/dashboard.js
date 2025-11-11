// JavaScript principal para el dashboard
document.addEventListener('DOMContentLoaded', function() {
    // Auto-refresh de estadísticas cada 5 minutos
    setInterval(function() {
        location.reload();
    }, 300000);
    
    // Efectos hover para cards
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});