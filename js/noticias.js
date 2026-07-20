
// noticias.js - Funcionalidades específicas da página de notícias

document.addEventListener('DOMContentLoaded', function() {
    // Social sharing
    const shareButtons = document.querySelectorAll('.social-share button, .social-share a');
    
    shareButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const url = window.location.href;
            const title = document.querySelector('h1').textContent;
            
            if (this.classList.contains('facebook') || this.querySelector('.bi-facebook')) {
                shareOnFacebook(url, title);
            } else if (this.classList.contains('twitter') || this.querySelector('.bi-twitter')) {
                shareOnTwitter(url, title);
            } else if (this.classList.contains('whatsapp') || this.querySelector('.bi-whatsapp')) {
                shareOnWhatsApp(url, title);
            }
        });
    });
    
    // Related news suggestions
    const currentCategory = document.querySelector('.badge.bg-primary')?.textContent;
    if (currentCategory) {
        fetchRelatedNews(currentCategory);
    }
    
    // Print functionality
    const printButton = document.getElementById('printNoticia');
    if (printButton) {
        printButton.addEventListener('click', function() {
            window.print();
        });
    }
    
    // Save to favorites (localStorage)
    const favoriteButton = document.getElementById('favoriteNoticia');
    if (favoriteButton) {
        const noticiaId = window.location.pathname.split('/').pop().replace('.php', '');
        
        // Check if already favorited
        const favorites = JSON.parse(localStorage.getItem('noticiasFavoritas') || '[]');
        if (favorites.includes(noticiaId)) {
            favoriteButton.innerHTML = '<i class="bi bi-heart-fill"></i> Remover dos favoritos';
        }
        
        favoriteButton.addEventListener('click', function() {
            let favorites = JSON.parse(localStorage.getItem('noticiasFavoritas') || '[]');
            
            if (favorites.includes(noticiaId)) {
                favorites = favorites.filter(id => id !== noticiaId);
                this.innerHTML = '<i class="bi bi-heart"></i> Adicionar aos favoritos';
                showNotification('Notícia removida dos favoritos');
            } else {
                favorites.push(noticiaId);
                this.innerHTML = '<i class="bi bi-heart-fill"></i> Remover dos favoritos';
                showNotification('Notícia adicionada aos favoritos');
            }
            
            localStorage.setItem('noticiasFavoritas', JSON.stringify(favorites));
        });
    }
    
    // Helper functions
    function shareOnFacebook(url, title) {
        window.open(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}&t=${encodeURIComponent(title)}`, 
                   'facebook-share-dialog', 
                   'width=800,height=600');
    }
    
    function shareOnTwitter(url, title) {
        window.open(`https://twitter.com/intent/tweet?url=${encodeURIComponent(url)}&text=${encodeURIComponent(title)}`, 
                   'twitter-share-dialog', 
                   'width=800,height=600');
    }
    
    function shareOnWhatsApp(url, title) {
        window.open(`https://wa.me/?text=${encodeURIComponent(title + ' ' + url)}`, 
                   'whatsapp-share-dialog', 
                   'width=800,height=600');
    }
    
    function fetchRelatedNews(category) {
        // This would make an AJAX request to get related news
        // For now, we'll just simulate it
        console.log('Fetching related news for category:', category);
        
        // Example AJAX request:
        /*
        fetch(`api/related-news.php?category=${encodeURIComponent(category)}`)
            .then(response => response.json())
            .then(data => {
                displayRelatedNews(data);
            });
        */
    }
    
    function displayRelatedNews(news) {
        const container = document.getElementById('relatedNews');
        if (!container) return;
        
        let html = '<h4>Notícias relacionadas</h4><div class="list-group">';
        
        news.forEach(item => {
            html += `
                <a href="noticia.php?id=${item.id}" class="list-group-item list-group-item-action">
                    <h6>${item.titulo}</h6>
                    <small class="text-muted">${item.data_publicacao}</small>
                </a>
            `;
        });
        
        html += '</div>';
        container.innerHTML = html;
    }
    
    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification alert alert-${type} alert-dismissible fade show`;
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        notification.style.position = 'fixed';
        notification.style.top = '20px';
        notification.style.right = '20px';
        notification.style.zIndex = '9999';
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
    
    // Read time estimation
    const articleContent = document.querySelector('.news-content');
    if (articleContent) {
        const text = articleContent.textContent;
        const wordCount = text.split(/\s+/).length;
        const readTime = Math.ceil(wordCount / 200); // 200 words per minute
        
        const readTimeElement = document.createElement('div');
        readTimeElement.className = 'read-time text-muted small mt-3';
        readTimeElement.innerHTML = `<i class="bi bi-clock"></i> Tempo de leitura: ${readTime} minuto${readTime > 1 ? 's' : ''}`;
        
        articleContent.appendChild(readTimeElement);
    }
});