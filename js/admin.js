
// admin.js - Funcionalidades do painel administrativo

document.addEventListener('DOMContentLoaded', function() {
    // Confirm delete actions
    document.querySelectorAll('a[onclick]').forEach(link => {
        if (link.textContent.includes('Excluir') || link.getAttribute('href').includes('action=delete')) {
            link.addEventListener('click', function(e) {
                if (!confirm('Tem certeza que deseja excluir este item?')) {
                    e.preventDefault();
                }
            });
        }
    });
    
    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let valid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.classList.add('is-invalid');
                    
                    // Create error message if not exists
                    if (!field.nextElementSibling || !field.nextElementSibling.classList.contains('invalid-feedback')) {
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'invalid-feedback';
                        errorDiv.textContent = 'Este campo é obrigatório.';
                        field.parentNode.appendChild(errorDiv);
                    }
                } else {
                    field.classList.remove('is-invalid');
                    field.classList.add('is-valid');
                }
            });
            
            if (!valid) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
            }
        });
    });
    
    // Image preview for file uploads
    const imageInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
    imageInputs.forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Create preview if not exists
                    let preview = input.parentNode.querySelector('.image-preview');
                    if (!preview) {
                        preview = document.createElement('img');
                        preview.className = 'image-preview img-thumbnail mt-2';
                        preview.style.maxWidth = '200px';
                        input.parentNode.appendChild(preview);
                    }
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });
    });
    
    // Character counter for textareas
    const textareas = document.querySelectorAll('textarea[maxlength]');
    textareas.forEach(textarea => {
        const maxLength = parseInt(textarea.getAttribute('maxlength')) || 500;
        const counter = document.createElement('small');
        counter.className = 'form-text text-muted float-end';
        counter.textContent = `${textarea.value.length}/${maxLength}`;
        
        textarea.parentNode.appendChild(counter);
        
        textarea.addEventListener('input', function() {
            const currentLength = this.value.length;
            counter.textContent = `${currentLength}/${maxLength}`;
            
            if (currentLength > maxLength * 0.9) {
                counter.classList.remove('text-muted');
                counter.classList.add('text-warning');
            } else {
                counter.classList.remove('text-warning');
                counter.classList.add('text-muted');
            }
            
            if (currentLength > maxLength) {
                this.value = this.value.substring(0, maxLength);
                counter.textContent = `${maxLength}/${maxLength}`;
            }
        });
    });
    
    // Toggle password visibility
    const passwordToggles = document.querySelectorAll('.password-toggle');
    passwordToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            const input = this.parentNode.querySelector('input');
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    });
    
    // Auto-suggest categories
    const categoryInputs = document.querySelectorAll('input[name="categoria"]');
    const existingCategories = ['Educação', 'Saúde', 'Infra-estruturas', 'Agricultura', 'Turismo', 'Governação', 'Eventos'];
    
    categoryInputs.forEach(input => {
        // Create datalist for suggestions
        const datalist = document.createElement('datalist');
        datalist.id = `categories-${Math.random().toString(36).substr(2, 9)}`;
        
        existingCategories.forEach(category => {
            const option = document.createElement('option');
            option.value = category;
            datalist.appendChild(option);
        });
        
        document.body.appendChild(datalist);
        input.setAttribute('list', datalist.id);
    });
    
    // File size validation
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            const maxSize = 10 * 1024 * 1024; // 10MB
            
            if (file && file.size > maxSize) {
                alert('O arquivo é muito grande. O tamanho máximo é 10MB.');
                this.value = '';
            }
        });
    });
    
    // Rich text editor initialization (simplified)
    const richTextAreas = document.querySelectorAll('textarea[name="conteudo"]');
    richTextAreas.forEach(textarea => {
        // Create simple toolbar
        const toolbar = document.createElement('div');
        toolbar.className = 'rich-toolbar btn-toolbar mb-2';
        toolbar.innerHTML = `
            <div class="btn-group btn-group-sm me-2">
                <button type="button" class="btn btn-outline-secondary" data-command="bold"><i class="bi bi-type-bold"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-command="italic"><i class="bi bi-type-italic"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-command="underline"><i class="bi bi-type-underline"></i></button>
            </div>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary" data-command="insertUnorderedList"><i class="bi bi-list-ul"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-command="insertOrderedList"><i class="bi bi-list-ol"></i></button>
            </div>
        `;
        
        textarea.parentNode.insertBefore(toolbar, textarea);
        
        // Add toolbar functionality
        toolbar.querySelectorAll('button').forEach(button => {
            button.addEventListener('click', function() {
                const command = this.getAttribute('data-command');
                document.execCommand(command, false, null);
                textarea.focus();
            });
        });
    });
    
    // Auto-save draft (for news and documents)
    let autoSaveTimer;
    const autoSaveForms = document.querySelectorAll('form[data-autosave]');
    
    autoSaveForms.forEach(form => {
        const inputs = form.querySelectorAll('input, textarea, select');
        const saveIndicator = document.createElement('div');
        saveIndicator.className = 'auto-save-indicator alert alert-info d-none';
        saveIndicator.innerHTML = '<i class="bi bi-save"></i> Rascunho salvo';
        form.appendChild(saveIndicator);
        
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                clearTimeout(autoSaveTimer);
                
                autoSaveTimer = setTimeout(() => {
                    // Simulate auto-save
                    saveIndicator.classList.remove('d-none');
                    
                    setTimeout(() => {
                        saveIndicator.classList.add('d-none');
                    }, 2000);
                    
                    // Here you would send data to server
                    console.log('Auto-saving...');
                }, 2000); // Save after 2 seconds of inactivity
            });
        });
    });
    
    // Tab navigation remember
    const tabLinks = document.querySelectorAll('.nav-tabs .nav-link');
    tabLinks.forEach(tab => {
        tab.addEventListener('click', function() {
            localStorage.setItem('lastActiveTab', this.getAttribute('href'));
        });
    });
    
    // Restore last active tab
    const lastActiveTab = localStorage.getItem('lastActiveTab');
    if (lastActiveTab) {
        const tabToActivate = document.querySelector(`.nav-tabs .nav-link[href="${lastActiveTab}"]`);
        if (tabToActivate) {
            tabToActivate.click();
        }
    }
});