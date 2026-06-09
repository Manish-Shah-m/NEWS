// Mobile Menu Toggle
document.addEventListener('DOMContentLoaded', () => {
  const mobileMenuToggle = document.getElementById('mobileMenuToggle');
  const mainNav = document.getElementById('mainNav');
  
  if (mobileMenuToggle) {
    mobileMenuToggle.addEventListener('click', () => {
      mainNav.classList.toggle('active');
      const icon = mobileMenuToggle.querySelector('i');
      icon.classList.toggle('ri-menu-line');
      icon.classList.toggle('ri-close-line');
    });
  }

  // Search Toggle
  const searchToggle = document.getElementById('searchToggle');
  const searchBar = document.getElementById('searchBar');
  
  if (searchToggle) {
    searchToggle.addEventListener('click', () => {
      searchBar.classList.toggle('active');
      if (searchBar.classList.contains('active')) {
        document.getElementById('searchInput').focus();
      }
    });
  }

  // Search Autocomplete
  const searchInput = document.getElementById('searchInput');
  const searchDropdown = document.getElementById('searchDropdown');
  let searchTimeout;

  if (searchInput && searchDropdown) {
    searchInput.addEventListener('input', (e) => {
      const query = e.target.value.trim();
      
      clearTimeout(searchTimeout);
      
      if (query.length < 2) {
        searchDropdown.classList.remove('active');
        return;
      }
      
      searchTimeout = setTimeout(() => {
        fetch(`search.php?ajax=1&q=${encodeURIComponent(query)}`)
          .then(res => res.json())
          .then(data => {
            if (data.length > 0) {
              searchDropdown.innerHTML = data.map(item => `
                <a href="article.php?slug=${item.slug}" class="search-result-item">
                  <div class="search-result-title">${escapeHtml(item.title)}</div>
                  <div class="search-result-meta">${escapeHtml(item.category)}</div>
                </a>
              `).join('');
              searchDropdown.classList.add('active');
            } else {
              searchDropdown.classList.remove('active');
            }
          })
          .catch(err => {
            console.error('Search error:', err);
            searchDropdown.classList.remove('active');
          });
      }, 300);
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
      if (!searchBar.contains(e.target)) {
        searchDropdown.classList.remove('active');
      }
    });
  }

  // Load More Articles
  const loadMoreBtn = document.getElementById('loadMoreBtn');
  if (loadMoreBtn) {
    let currentPage = 1;
    
    loadMoreBtn.addEventListener('click', async () => {
      currentPage++;
      loadMoreBtn.disabled = true;
      loadMoreBtn.innerHTML = '<span class="loading-spinner"></span> Loading...';
      
      try {
        const response = await fetch(`index.php?ajax=1&page=${currentPage}`);
        const data = await response.json();
        
        if (data.articles && data.articles.length > 0) {
          const grid = document.querySelector('.articles-grid');
          data.articles.forEach(article => {
            const card = createArticleCard(article);
            grid.insertAdjacentHTML('beforeend', card);
          });
          
          loadMoreBtn.disabled = false;
          loadMoreBtn.innerHTML = 'Load More';
          
          if (!data.hasMore) {
            loadMoreBtn.style.display = 'none';
          }
        } else {
          loadMoreBtn.style.display = 'none';
        }
      } catch (error) {
        console.error('Load more error:', error);
        loadMoreBtn.disabled = false;
        loadMoreBtn.innerHTML = 'Load More';
      }
    });
  }

  // Share Buttons
  const shareButtons = document.querySelectorAll('.btn-share');
  shareButtons.forEach(btn => {
    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const platform = btn.dataset.platform;
      const url = window.location.href;
      const title = document.querySelector('.article-title')?.textContent || 'Check this out';
      
      if (platform === 'copy') {
        try {
          await navigator.clipboard.writeText(url);
          const originalText = btn.innerHTML;
          btn.innerHTML = '<i class="ri-check-line"></i> Copied!';
          setTimeout(() => {
            btn.innerHTML = originalText;
          }, 2000);
        } catch (err) {
          console.error('Copy error:', err);
        }
      } else if (platform === 'twitter') {
        window.open(`https://twitter.com/intent/tweet?url=${encodeURIComponent(url)}&text=${encodeURIComponent(title)}`, '_blank', 'width=550,height=420');
      } else if (platform === 'facebook') {
        window.open(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`, '_blank', 'width=550,height=420');
      }
    });
  });

  // Newsletter Form
  const newsletterForm = document.getElementById('newsletterForm');
  if (newsletterForm) {
    newsletterForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const email = newsletterForm.querySelector('input[type="email"]').value;
      const messageEl = document.getElementById('newsletterMessage');
      
      try {
        const response = await fetch('subscribe.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ email })
        });
        
        const data = await response.json();
        messageEl.textContent = data.message || 'Thank you for subscribing!';
        messageEl.style.color = '#155724';
        newsletterForm.reset();
      } catch (error) {
        messageEl.textContent = 'Something went wrong. Please try again.';
        messageEl.style.color = '#DC2626';
      }
    });
  }
});

// Helper Functions
function escapeHtml(text) {
  const map = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;'
  };
  return text.replace(/[&<>"']/g, m => map[m]);
}

function createArticleCard(article) {
  return `
    <article class="article-card">
      <div class="article-card-image">
        <a href="article.php?slug=${escapeHtml(article.slug)}">
          <img src="${escapeHtml(article.featured_image || 'https://via.placeholder.com/800x450/DDDDDD/666666?text=No+Image')}" 
               alt="${escapeHtml(article.title)}"
               loading="lazy">
        </a>
      </div>
      <span class="article-card-category">${escapeHtml(article.category_name)}</span>
      <h3 class="article-card-title">
        <a href="article.php?slug=${escapeHtml(article.slug)}">${escapeHtml(article.title)}</a>
      </h3>
      <p class="article-card-excerpt">${escapeHtml(article.excerpt || '')}</p>
      <div class="article-card-meta">
        ${escapeHtml(article.author_name)} • ${escapeHtml(article.time_ago)}
      </div>
    </article>
  `;
}