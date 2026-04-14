// Date validation and UI functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize date pickers with min date as today
    const today = new Date().toISOString().split('T')[0];
    const checkInInput = document.getElementById('check_in');
    const checkOutInput = document.getElementById('check_out');
    
    if (checkInInput) {
        checkInInput.min = today;
        
        checkInInput.addEventListener('change', function() {
            if (checkOutInput) {
                checkOutInput.min = this.value;
                if (checkOutInput.value && checkOutInput.value < this.value) {
                    checkOutInput.value = this.value;
                }
            }
        });
    }
    
    if (checkOutInput) {
        checkOutInput.min = today;
    }
    
    // Form validation for booking
    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            let isValid = true;
            const inputs = this.querySelectorAll('input[required], select[required]');
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    isValid = false;
                    showAlert(input, 'This field is required');
                } else {
                    hideAlert(input);
                }
            });
            
            // Validate dates
            if (checkInInput && checkOutInput) {
                const checkIn = new Date(checkInInput.value);
                const checkOut = new Date(checkOutInput.value);
                
                if (checkOut <= checkIn) {
                    isValid = false;
                    showAlert(checkOutInput, 'Check-out date must be after check-in date');
                }
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    }
    
    // Availability check form
    const availabilityForm = document.getElementById('availabilityForm');
    if (availabilityForm) {
        availabilityForm.addEventListener('submit', function(e) {
            const checkIn = document.getElementById('avail_check_in');
            const checkOut = document.getElementById('avail_check_out');
            
            if (checkIn && checkOut) {
                const checkInDate = new Date(checkIn.value);
                const checkOutDate = new Date(checkOut.value);
                
                if (checkOutDate <= checkInDate) {
                    e.preventDefault();
                    alert('Check-out date must be after check-in date');
                }
            }
        });
    }
    
    // Alert functions
    function showAlert(element, message) {
        let alert = element.nextElementSibling;
        if (!alert || !alert.classList.contains('field-error')) {
            alert = document.createElement('div');
            alert.className = 'field-error';
            alert.style.color = '#dc3545';
            alert.style.fontSize = '0.875rem';
            alert.style.marginTop = '5px';
            element.parentNode.insertBefore(alert, element.nextSibling);
        }
        alert.textContent = message;
    }
    
    function hideAlert(element) {
        const alert = element.nextElementSibling;
        if (alert && alert.classList.contains('field-error')) {
            alert.remove();
        }
    }
    
    // Room capacity validation
    const adultsInput = document.getElementById('adults');
    const childrenInput = document.getElementById('children');
    const capacityInput = document.getElementById('capacity');
    
    if (adultsInput && capacityInput) {
        adultsInput.addEventListener('change', validateCapacity);
        if (childrenInput) {
            childrenInput.addEventListener('change', validateCapacity);
        }
    }
    
    function validateCapacity() {
        const capacity = parseInt(capacityInput.value);
        const adults = parseInt(adultsInput.value) || 0;
        const children = parseInt(childrenInput.value) || 0;
        const total = adults + children;
        
        if (total > capacity) {
            alert(`This room can only accommodate ${capacity} persons. Please select another room or reduce the number of guests.`);
            adultsInput.value = Math.min(adults, capacity);
            if (childrenInput) {
                childrenInput.value = 0;
            }
        }
    }
    
    // Admin room features management
    const featuresContainer = document.getElementById('featuresContainer');
    const addFeatureBtn = document.getElementById('addFeature');
    
    if (addFeatureBtn && featuresContainer) {
        addFeatureBtn.addEventListener('click', function() {
            const input = document.createElement('input');
            input.type = 'text';
            input.name = 'features[]';
            input.className = 'form-control';
            input.placeholder = 'Enter feature';
            input.style.marginTop = '5px';
            
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-danger';
            removeBtn.innerHTML = '<i class="fas fa-times"></i>';
            removeBtn.style.marginLeft = '10px';
            removeBtn.style.padding = '5px 10px';
            removeBtn.onclick = function() {
                featuresContainer.removeChild(input);
                featuresContainer.removeChild(removeBtn);
            };
            
            featuresContainer.appendChild(input);
            featuresContainer.appendChild(removeBtn);
        });
    }
    
    // Auto-generate booking reference
    const generateReferenceBtn = document.getElementById('generateReference');
    if (generateReferenceBtn) {
        generateReferenceBtn.addEventListener('click', function() {
            const refInput = document.getElementById('booking_reference');
            if (refInput) {
                refInput.value = 'BOOK-' + Date.now().toString().slice(-8);
            }
        });
    }
});