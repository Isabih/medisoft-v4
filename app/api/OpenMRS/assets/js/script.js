// Form functionality and validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('registrationForm');
    
    if (form) {
        // Form submission handling
        form.addEventListener('submit', function(e) {
            // Add loading state
            form.classList.add('form-submitting');
            
            // Change button text
            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.textContent = 'Registering Patient...';
                submitButton.disabled = true;
            }
            
            // Basic validation before submission
            if (!validateForm()) {
                e.preventDefault();
                form.classList.remove('form-submitting');
                if (submitButton) {
                    submitButton.textContent = 'Register Patient';
                    submitButton.disabled = false;
                }
                return false;
            }
        });
        
        // Real-time validation
        const requiredFields = ['first_name', 'last_name', 'gender', 'date_of_birth', 'registration_location'];
        requiredFields.forEach(function(fieldName) {
            const field = document.getElementById(fieldName);
            if (field) {
                field.addEventListener('blur', function() {
                    validateField(this);
                });
                
                field.addEventListener('input', function() {
                    if (this.classList.contains('error')) {
                        validateField(this);
                    }
                });
            }
        });
        
        // Email validation
        const emailField = document.getElementById('email');
        if (emailField) {
            emailField.addEventListener('blur', function() {
                validateEmail(this);
            });
        }
        
        // Date of birth validation
        const dobField = document.getElementById('date_of_birth');
        if (dobField) {
            dobField.addEventListener('change', function() {
                validateDateOfBirth(this);
            });
        }
        
        // Phone number formatting (basic)
        const phoneFields = document.querySelectorAll('input[type="tel"]');
        phoneFields.forEach(function(field) {
            field.addEventListener('input', function(e) {
                // Remove non-numeric characters except +, -, (, ), and spaces
                this.value = this.value.replace(/[^\d\+\-\(\)\s]/g, '');
            });
        });
    }
});

// Reset form function
function resetForm() {
    const form = document.getElementById('registrationForm');
    if (form && confirm('Are you sure you want to reset the form? All entered data will be lost.')) {
        form.reset();
        
        // Remove any error classes
        const errorFields = form.querySelectorAll('.error');
        errorFields.forEach(function(field) {
            field.classList.remove('error');
        });
        
        // Remove any error messages
        const errorMessages = form.querySelectorAll('.field-error');
        errorMessages.forEach(function(message) {
            message.remove();
        });
    }
}

// Form validation functions
function validateForm() {
    let isValid = true;
    const form = document.getElementById('registrationForm');
    
    // Remove existing error messages
    const errorMessages = form.querySelectorAll('.field-error');
    errorMessages.forEach(function(message) {
        message.remove();
    });
    
    // Validate required fields
    const requiredFields = [
        { id: 'first_name', name: 'First Name' },
        { id: 'last_name', name: 'Last Name' },
        { id: 'gender', name: 'Gender' },
        { id: 'date_of_birth', name: 'Date of Birth' },
        { id: 'registration_location', name: 'Registration Location' }
    ];
    
    requiredFields.forEach(function(field) {
        const element = document.getElementById(field.id);
        if (element && !element.value.trim()) {
            showFieldError(element, field.name + ' is required');
            isValid = false;
        }
    });
    
    // Validate email if provided
    const emailField = document.getElementById('email');
    if (emailField && emailField.value.trim() && !isValidEmail(emailField.value)) {
        showFieldError(emailField, 'Please enter a valid email address');
        isValid = false;
    }
    
    // Validate date of birth
    const dobField = document.getElementById('date_of_birth');
    if (dobField && dobField.value) {
        const dob = new Date(dobField.value);
        const today = new Date();
        
        if (dob > today) {
            showFieldError(dobField, 'Date of birth cannot be in the future');
            isValid = false;
        }
        
        // Check if age is reasonable (not more than 150 years)
        const age = today.getFullYear() - dob.getFullYear();
        if (age > 150) {
            showFieldError(dobField, 'Please enter a valid date of birth');
            isValid = false;
        }
    }
    
    return isValid;
}

function validateField(field) {
    const value = field.value.trim();
    
    // Remove existing error for this field
    removeFieldError(field);
    
    if (field.hasAttribute('required') && !value) {
        const fieldName = field.previousElementSibling.textContent.replace(' *', '');
        showFieldError(field, fieldName + ' is required');
        return false;
    }
    
    return true;
}

function validateEmail(field) {
    const value = field.value.trim();
    
    // Remove existing error
    removeFieldError(field);
    
    if (value && !isValidEmail(value)) {
        showFieldError(field, 'Please enter a valid email address');
        return false;
    }
    
    return true;
}

function validateDateOfBirth(field) {
    const value = field.value;
    
    // Remove existing error
    removeFieldError(field);
    
    if (value) {
        const dob = new Date(value);
        const today = new Date();
        
        if (dob > today) {
            showFieldError(field, 'Date of birth cannot be in the future');
            return false;
        }
        
        const age = today.getFullYear() - dob.getFullYear();
        if (age > 150) {
            showFieldError(field, 'Please enter a valid date of birth');
            return false;
        }
    }
    
    return true;
}

function showFieldError(field, message) {
    // Add error class to field
    field.classList.add('error');
    
    // Create error message element
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.style.color = '#dc3545';
    errorDiv.style.fontSize = '0.875rem';
    errorDiv.style.marginTop = '5px';
    errorDiv.textContent = message;
    
    // Insert error message after the field
    field.parentNode.insertBefore(errorDiv, field.nextSibling);
}

function removeFieldError(field) {
    // Remove error class
    field.classList.remove('error');
    
    // Remove error message
    const errorMessage = field.parentNode.querySelector('.field-error');
    if (errorMessage) {
        errorMessage.remove();
    }
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Auto-hide success/error messages after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const messages = document.querySelectorAll('.success-message, .error-message');
    messages.forEach(function(message) {
        setTimeout(function() {
            message.style.opacity = '0';
            message.style.transition = 'opacity 0.5s ease';
            setTimeout(function() {
                message.style.display = 'none';
            }, 500);
        }, 5000);
    });
});

// Add CSS for error state
const style = document.createElement('style');
style.textContent = `
    .error {
        border-color: #dc3545 !important;
    }
    
    .error:focus {
        border-color: #dc3545 !important;
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
    }
    
    .field-error {
        color: #dc3545;
        font-size: 0.875rem;
        margin-top: 5px;
    }
`;
document.head.appendChild(style);

// Rwanda Address Hierarchy - Cascading Dropdowns
document.addEventListener('DOMContentLoaded', function() {
    const provinceSelect = document.getElementById('province');
    const districtSelect = document.getElementById('district');
    const sectorSelect = document.getElementById('sector');
    const cellSelect = document.getElementById('cell');
    const villageSelect = document.getElementById('village');
    
    // Load provinces on page load
    if (provinceSelect) {
        loadProvinces();
        
        // Province change event
        provinceSelect.addEventListener('change', function() {
            const provinceId = this.value;
            resetDropdown(districtSelect, 'Select District');
            resetDropdown(sectorSelect, 'Select Sector');
            resetDropdown(cellSelect, 'Select Cell');
            resetDropdown(villageSelect, 'Select Village');
            
            if (provinceId) {
                loadDistricts(provinceId);
                districtSelect.disabled = false;
            } else {
                districtSelect.disabled = true;
            }
        });
        
        // District change event
        districtSelect.addEventListener('change', function() {
            const districtId = this.value;
            resetDropdown(sectorSelect, 'Select Sector');
            resetDropdown(cellSelect, 'Select Cell');
            resetDropdown(villageSelect, 'Select Village');
            
            if (districtId) {
                loadSectors(districtId);
                sectorSelect.disabled = false;
            } else {
                sectorSelect.disabled = true;
            }
        });
        
        // Sector change event
        sectorSelect.addEventListener('change', function() {
            const sectorId = this.value;
            resetDropdown(cellSelect, 'Select Cell');
            resetDropdown(villageSelect, 'Select Village');
            
            if (sectorId) {
                loadCells(sectorId);
                cellSelect.disabled = false;
            } else {
                cellSelect.disabled = true;
            }
        });
        
        // Cell change event
        cellSelect.addEventListener('change', function() {
            const cellId = this.value;
            resetDropdown(villageSelect, 'Select Village');
            
            if (cellId) {
                loadVillages(cellId);
                villageSelect.disabled = false;
            } else {
                villageSelect.disabled = true;
            }
        });
    }
});

function loadProvinces() {
    fetchAddressData('province', null, function(data) {
        populateDropdown('province', data);
    });
}

function loadDistricts(provinceId) {
    fetchAddressData('district', provinceId, function(data) {
        populateDropdown('district', data);
    });
}

function loadSectors(districtId) {
    fetchAddressData('sector', districtId, function(data) {
        populateDropdown('sector', data);
    });
}

function loadCells(sectorId) {
    fetchAddressData('cell', sectorId, function(data) {
        populateDropdown('cell', data);
    });
}

function loadVillages(cellId) {
    fetchAddressData('village', cellId, function(data) {
        populateDropdown('village', data);
    });
}

function fetchAddressData(level, parentId, callback) {
    let url = `get_address_hierarchy.php?level=${level}`;
    if (parentId) {
        url += `&parent=${encodeURIComponent(parentId)}`;
    }
    
    fetch(url)
        .then(response => response.json())
        .then(result => {
            if (result.success && result.data) {
                callback(result.data);
            } else {
                console.error('Error fetching address data:', result.error);
                callback([]);
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            callback([]);
        });
}

function populateDropdown(dropdownId, data) {
    const dropdown = document.getElementById(dropdownId);
    const defaultOption = dropdown.options[0].text;
    
    // Clear existing options except the first one
    dropdown.innerHTML = `<option value="">${defaultOption}</option>`;
    
    // Add new options
    data.forEach(item => {
        const option = document.createElement('option');
        option.value = item.addressHierarchyEntryId || item.uuid || item.id;
        option.textContent = item.name || item.display || item.userGeneratedId;
        dropdown.appendChild(option);
    });
}

function resetDropdown(dropdown, defaultText) {
    dropdown.innerHTML = `<option value="">${defaultText}</option>`;
    dropdown.disabled = true;
}
