/**
 * Validation côté client améliorée
 */
(function() {
    'use strict';

    // Sélecteurs
    const forms = document.querySelectorAll('.php-email-form');
    
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(form);
            const submitButton = form.querySelector('button[type="submit"]');
            const loading = form.querySelector('.loading');
            const errorMessage = form.querySelector('.error-message');
            const sentMessage = form.querySelector('.sent-message');
            
            // Reset messages
            hideMessage(loading);
            hideMessage(errorMessage);
            hideMessage(sentMessage);
            
            // Validation côté client
            if (!validateForm(form)) {
                showMessage(errorMessage, 'Veuillez corriger les erreurs dans le formulaire.');
                return;
            }
            
            // Désactiver le bouton
            submitButton.disabled = true;
            showMessage(loading);
            
            // Envoi AJAX
            fetch(form.getAttribute('action'), {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(sentMessage, data.message);
                    form.reset();
                } else {
                    showMessage(errorMessage, data.message);
                }
            })
            .catch(error => {
                showMessage(errorMessage, 'Une erreur réseau est survenue. Veuillez réessayer.');
                console.error('Error:', error);
            })
            .finally(() => {
                submitButton.disabled = false;
                hideMessage(loading);
            });
        });
    });
    
    function validateForm(form) {
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        
        requiredFields.forEach(field => {
            field.classList.remove('is-invalid');
            
            if (!field.value.trim()) {
                field.classList.add('is-invalid');
                isValid = false;
            }
            
            // Validation email spécifique
            if (field.type === 'email' && field.value) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(field.value)) {
                    field.classList.add('is-invalid');
                    isValid = false;
                }
            }
        });
        
        return isValid;
    }
    
    function showMessage(element, text = '') {
        if (text) element.textContent = text;
        element.style.display = 'block';
    }
    
    function hideMessage(element) {
        element.style.display = 'none';
    }
    
    // Validation en temps réel
    document.addEventListener('input', function(e) {
        if (e.target.hasAttribute('required')) {
            if (e.target.value.trim()) {
                e.target.classList.remove('is-invalid');
            } else {
                e.target.classList.add('is-invalid');
            }
        }
    });
})();