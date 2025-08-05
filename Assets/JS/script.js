document.addEventListener('DOMContentLoaded', () => {
    // Current booking state
    let currentBooking = {
        busId: '',
        busName: '',
        basePrice: 0,
        selectedSeats: [],
        totalPrice: 0,
        departure: '',
        destination: '',
        date: ''
    };

    // Enhanced form validation for booking form
    const bookingForm = document.querySelector('form[action="book_ticket.php"]');
    if (bookingForm) {
        bookingForm.addEventListener('submit', (e) => {
            const errors = validateBookingForm(bookingForm);
            
            if (errors.length > 0) {
                e.preventDefault();
                showFormErrors(errors);
            }
        });
    }

    // Validate all booking form fields
    function validateBookingForm(form) {
        const errors = [];
        const routeSelect = form.querySelector('select[name="route_id"]');
        const seatInput = form.querySelector('input[name="seat_no"]');
        const paymentSelect = form.querySelector('select[name="payment_method"]');
        const travelDateInput = form.querySelector('input[name="travel_date"]');
        const userIdInput = form.querySelector('input[name="user_id"]');

        // Route validation
        if (!routeSelect || !routeSelect.value) {
            errors.push('Please select a valid bus route.');
        }

        // Seat validation
        if (!seatInput || !seatInput.value || Number(seatInput.value) <= 0) {
            errors.push('Please enter a valid seat number.');
        } else if (currentBooking.selectedSeats.length === 0) {
            errors.push('Please select at least one seat.');
        }

        // Payment method validation
        if (!paymentSelect || !paymentSelect.value) {
            errors.push('Please select a payment method.');
        }

        // Date validation
        if (travelDateInput) {
            const selectedDate = new Date(travelDateInput.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (selectedDate < today) {
                errors.push('Travel date cannot be in the past.');
            }
        }

        // User validation
        if (!userIdInput || !userIdInput.value) {
            errors.push('User session expired. Please login again.');
        }

        return errors;
    }

    // Display form errors in a user-friendly way
    function showFormErrors(errors) {
        // Remove any existing error messages
        const existingErrors = document.querySelectorAll('.error-message');
        existingErrors.forEach(error => error.remove());

        // Create error container if it doesn't exist
        let errorContainer = document.getElementById('error-container');
        if (!errorContainer) {
            errorContainer = document.createElement('div');
            errorContainer.id = 'error-container';
            errorContainer.classList.add('alert', 'alert-danger');
            errorContainer.style.margin = '1rem 0';
            
            const form = document.querySelector('form');
            form.insertBefore(errorContainer, form.firstChild);
        }

        // Clear previous errors
        errorContainer.innerHTML = '';

        // Add title
        const title = document.createElement('h4');
        title.textContent = 'Please fix the following issues:';
        title.style.marginBottom = '0.5rem';
        errorContainer.appendChild(title);

        // Add error list
        const errorList = document.createElement('ul');
        errorList.style.listStyleType = 'disc';
        errorList.style.paddingLeft = '1.5rem';
        errorList.style.margin = '0';

        errors.forEach(error => {
            const item = document.createElement('li');
            item.textContent = error;
            item.style.marginBottom = '0.25rem';
            errorList.appendChild(item);
        });

        errorContainer.appendChild(errorList);

        // Scroll to error messages
        errorContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Seat selection functionality
    const seatElements = document.querySelectorAll('.seat.available');
    if (seatElements.length > 0) {
        seatElements.forEach(seat => {
            seat.addEventListener('click', function() {
                const seatNumber = this.getAttribute('data-seat');
                const isPremium = this.classList.contains('premium');
                const seatPrice = isPremium ? currentBooking.basePrice * 1.2 : currentBooking.basePrice;

                if (this.classList.contains('selected')) {
                    // Deselect seat
                    this.classList.remove('selected');
                    currentBooking.selectedSeats = currentBooking.selectedSeats.filter(s => s.number !== seatNumber);
                } else {
                    // Select seat
                    this.classList.add('selected');
                    currentBooking.selectedSeats.push({
                        number: seatNumber,
                        price: seatPrice,
                        premium: isPremium
                    });
                }

                updateSelectedSeatsDisplay();
            });
        });
    }

    // Update selected seats display
    function updateSelectedSeatsDisplay() {
        const selectedSeatsList = document.getElementById('selected-seats-list');
        const totalPriceElement = document.getElementById('total-price');
        
        if (selectedSeatsList && totalPriceElement) {
            selectedSeatsList.innerHTML = '';
            currentBooking.totalPrice = 0;

            currentBooking.selectedSeats.forEach(seat => {
                const seatElement = document.createElement('div');
                seatElement.className = 'selected-seat-item';
                seatElement.innerHTML = `
                    <span>Seat ${seat.number}</span>
                    <span>Rs. ${seat.price.toFixed(2)}</span>
                    <button class="remove-seat" data-seat="${seat.number}">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                selectedSeatsList.appendChild(seatElement);

                currentBooking.totalPrice += seat.price;
            });

            totalPriceElement.textContent = `Rs. ${currentBooking.totalPrice.toFixed(2)}`;

            // Add event listeners to remove buttons
            document.querySelectorAll('.remove-seat').forEach(button => {
                button.addEventListener('click', function() {
                    const seatNumber = this.getAttribute('data-seat');
                    const seatElement = document.querySelector(`.seat[data-seat="${seatNumber}"]`);
                    
                    if (seatElement) {
                        seatElement.classList.remove('selected');
                        currentBooking.selectedSeats = currentBooking.selectedSeats.filter(s => s.number !== seatNumber);
                        updateSelectedSeatsDisplay();
                    }
                });
            });
        }
    }

    // Smooth scroll for anchor links
    const anchorLinks = document.querySelectorAll('a[href^="#"]');
    anchorLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetID = this.getAttribute('href').substr(1);
            const targetElement = document.getElementById(targetID);
            
            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
                
                // Update URL without jumping
                if (history.pushState) {
                    history.pushState(null, null, '#' + targetID);
                } else {
                    location.hash = '#' + targetID;
                }
            }
        });
    });

    // Initialize date picker with min date as today
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        if (!input.value) {
            const today = new Date().toISOString().split('T')[0];
            input.value = today;
        }
        input.min = new Date().toISOString().split('T')[0];
    });
});