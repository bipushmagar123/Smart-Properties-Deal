const menuBtn = document.getElementById('menu-btn');
const menu = document.querySelector('.menu');

if (menuBtn) {
    menuBtn.addEventListener('click', () => {
        menu.classList.toggle('active');
    });
}

document.addEventListener('click', (e) => {
    if (menu && !menu.contains(e.target) && !menuBtn.contains(e.target)) {
        menu.classList.remove('active');
    }
});

// Image gallery for property view
function changeImage(src) {
    const mainImage = document.getElementById('mainImage');
    if (mainImage) {
        mainImage.src = src;
    }
}

// Form validation
const forms = document.querySelectorAll('form');
forms.forEach(form => {
    form.addEventListener('submit', (e) => {
        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.style.borderColor = 'red';
            } else {
                field.style.borderColor = '';
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill all required fields');
        }
    });
});

// Auto-hide success/error messages after 5 seconds
setTimeout(() => {
    const messages = document.querySelectorAll('.success-msg, .error-msg');
    messages.forEach(msg => {
        msg.style.transition = 'opacity 0.5s';
        msg.style.opacity = '0';
        setTimeout(() => msg.remove(), 500);
    });
}, 5000);

// Price range slider (if implementing advanced search)
const minPrice = document.querySelector('select[name="minimum"]');
const maxPrice = document.querySelector('select[name="maximum"]');

if (minPrice && maxPrice) {
    minPrice.addEventListener('change', () => {
        const minVal = parseInt(minPrice.value);
        const maxVal = parseInt(maxPrice.value);
        
        if (minVal && maxVal && minVal > maxVal) {
            alert('Minimum price cannot be greater than maximum price');
            minPrice.value = '';
        }
    });
    
    maxPrice.addEventListener('change', () => {
        const minVal = parseInt(minPrice.value);
        const maxVal = parseInt(maxPrice.value);
        
        if (minVal && maxVal && maxVal < minVal) {
            alert('Maximum price cannot be less than minimum price');
            maxPrice.value = '';
        }
    });
}

// Confirm before delete
const deleteLinks = document.querySelectorAll('a[href*="delete"]');
deleteLinks.forEach(link => {
    if (!link.onclick) {
        link.addEventListener('click', (e) => {
            if (!confirm('Are you sure you want to delete this?')) {
                e.preventDefault();
            }
        });
    }
});

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (href !== '#' && href !== '') {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }
    });
});

// Image preview before upload
const imageInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
imageInputs.forEach(input => {
    input.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            // Check file size (5MB max)
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must be less than 5MB');
                this.value = '';
                return;
            }
            
            // Check file type
            if (!file.type.match('image.*')) {
                alert('Please select an image file');
                this.value = '';
                return;
            }
        }
    });
});

// Search form validation
const searchForm = document.querySelector('form[action="search.php"]');
if (searchForm) {
    searchForm.addEventListener('submit', (e) => {
        const location = searchForm.querySelector('[name="location"]').value;
        const type = searchForm.querySelector('[name="type"]').value;
        const offer = searchForm.querySelector('[name="offer"]').value;
        const minimum = searchForm.querySelector('[name="minimum"]').value;
        const maximum = searchForm.querySelector('[name="maximum"]').value;
        
        if (!location || !type || !offer || !minimum || !maximum) {
            e.preventDefault();
            alert('Please fill all search criteria');
        }
    });
}

// Lazy loading for images
if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                if (img.dataset.src) {
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    observer.unobserve(img);
                }
            }
        });
    });
    
    document.querySelectorAll('img[data-src]').forEach(img => {
        imageObserver.observe(img);
    });
}

// Auto-format phone number input
const phoneInputs = document.querySelectorAll('input[type="tel"]');
phoneInputs.forEach(input => {
    input.addEventListener('input', (e) => {
        // Remove non-numeric characters
        let value = e.target.value.replace(/\D/g, '');
        // Limit to 10 digits for Nepali numbers
        if (value.length > 10) {
            value = value.slice(0, 10);
        }
        e.target.value = value;
    });
});

// Save form data to localStorage for recovery
const propertyForms = document.querySelectorAll('form[action*="property"]');
propertyForms.forEach(form => {
    // Load saved data on page load
    const savedData = localStorage.getItem('propertyFormData');
    if (savedData && window.location.pathname.includes('add_property')) {
        const data = JSON.parse(savedData);
        Object.keys(data).forEach(key => {
            const field = form.querySelector(`[name="${key}"]`);
            if (field && field.type !== 'file') {
                field.value = data[key];
            }
        });
    }
    
    // Save data on input
    form.addEventListener('input', () => {
        const formData = {};
        new FormData(form).forEach((value, key) => {
            if (key !== 'image1' && key !== 'image2' && key !== 'image3' && key !== 'image4') {
                formData[key] = value;
            }
        });
        localStorage.setItem('propertyFormData', JSON.stringify(formData));
    });
    
    // Clear saved data on successful submit
    form.addEventListener('submit', () => {
        setTimeout(() => {
            localStorage.removeItem('propertyFormData');
        }, 1000);
    });
});

console.log('Smart Properties Deal - JavaScript Loaded Successfully');