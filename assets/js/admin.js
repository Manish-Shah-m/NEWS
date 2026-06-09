document.addEventListener('DOMContentLoaded', () => {
  
  // Slug Generator
  const titleInput = document.getElementById('titleInput');
  const slugInput = document.getElementById('slugInput');
  
  if (titleInput && slugInput) {
    titleInput.addEventListener('input', (e) => {
      const title = e.target.value;
      const slug = generateSlug(title);
      slugInput.value = slug;
    });
  }

  // Character Counters
  const charCountFields = document.querySelectorAll('[data-char-limit]');
  charCountFields.forEach(field => {
    const limit = parseInt(field.dataset.charLimit);
    const counterId = field.dataset.counter;
    const counter = document.getElementById(counterId);
    
    if (counter) {
      const updateCounter = () => {
        const current = field.value.length;
        counter.textContent = `${current} / ${limit}`;
        if (current > limit) {
          counter.style.color = '#DC2626';
        } else {
          counter.style.color = '#64748B';
        }
      };
      
      updateCounter();
      field.addEventListener('input', updateCounter);
    }
  });

  // Image Preview
  const imageInput = document.getElementById('imageInput');
  const imagePreview = document.getElementById('imagePreview');
  
  if (imageInput && imagePreview) {
    imageInput.addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
          imagePreview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
          imagePreview.style.display = 'block';
        };
        reader.readAsDataURL(file);
      }
    });
  }

  // Initialize Quill Editor
  if (document.getElementById('contentEditor')) {
    const quill = new Quill('#contentEditor', {
      theme: 'snow',
      modules: {
        toolbar: [
          ['bold', 'italic', 'underline', 'strike'],
          [{ 'header': [2, 3, false] }],
          [{ 'list': 'ordered'}, { 'list': 'bullet' }],
          ['blockquote'],
          ['link'],
          ['clean']
        ]
      }
    });

    // Sync Quill content to hidden input
    const contentInput = document.getElementById('contentInput');
    if (contentInput) {
      const form = contentInput.closest('form');
      form.addEventListener('submit', () => {
        contentInput.value = quill.root.innerHTML;
      });

      // Load initial content
      if (contentInput.value) {
        quill.root.innerHTML = contentInput.value;
      }
    }
  }

  // Delete Confirmation
  const deleteForms = document.querySelectorAll('.delete-form');
  deleteForms.forEach(form => {
    form.addEventListener('submit', (e) => {
      const itemName = form.dataset.itemName || 'this item';
      if (!confirm(`Are you sure you want to delete ${itemName}? This action cannot be undone.`)) {
        e.preventDefault();
      }
    });
  });

  // Status Toggle (AJAX)
  const statusToggles = document.querySelectorAll('.status-toggle');
  statusToggles.forEach(toggle => {
    toggle.addEventListener('click', async (e) => {
      e.preventDefault();
      const articleId = toggle.dataset.id;
      const currentStatus = toggle.dataset.status;
      const newStatus = currentStatus === 'published' ? 'draft' : 'published';
      
      try {
        const response = await fetch('toggle-status.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id: articleId, status: newStatus })
        });
        
        const data = await response.json();
        if (data.success) {
          toggle.dataset.status = newStatus;
          toggle.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
          toggle.className = `status-badge status-${newStatus}`;
        }
      } catch (error) {
        console.error('Status toggle error:', error);
      }
    });
  });

  // Bulk Delete
  const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
  if (bulkDeleteBtn) {
    bulkDeleteBtn.addEventListener('click', () => {
      const checkboxes = document.querySelectorAll('.item-checkbox:checked');
      if (checkboxes.length === 0) {
        alert('Please select at least one item to delete.');
        return;
      }
      
      if (confirm(`Are you sure you want to delete ${checkboxes.length} item(s)?`)) {
        const form = document.getElementById('bulkForm');
        form.submit();
      }
    });
  }

  // Select All Checkbox
  const selectAllCheckbox = document.getElementById('selectAll');
  if (selectAllCheckbox) {
    selectAllCheckbox.addEventListener('change', (e) => {
      const checkboxes = document.querySelectorAll('.item-checkbox');
      checkboxes.forEach(cb => cb.checked = e.target.checked);
    });
  }

  // Form Validation
  const requiredFields = document.querySelectorAll('[required]');
  requiredFields.forEach(field => {
    field.addEventListener('invalid', (e) => {
      e.preventDefault();
      field.classList.add('error');
      
      let errorMsg = field.parentElement.querySelector('.form-error');
      if (!errorMsg) {
        errorMsg = document.createElement('div');
        errorMsg.className = 'form-error';
        field.parentElement.appendChild(errorMsg);
      }
      
      errorMsg.textContent = field.validationMessage;
    });
    
    field.addEventListener('input', () => {
      field.classList.remove('error');
      const errorMsg = field.parentElement.querySelector('.form-error');
      if (errorMsg) {
        errorMsg.remove();
      }
    });
  });
});

// Helper Functions
function generateSlug(text) {
  return text
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');
}