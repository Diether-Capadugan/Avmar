document.addEventListener('DOMContentLoaded', function() {
    // --- 1. SIDEBAR LOGIC ---
    const navToggle = document.getElementById('navToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const closeSidebar = document.getElementById('closeSidebar');

    function openMenu() { if(sidebar && overlay) { sidebar.classList.add('open'); overlay.classList.add('active'); } }
    function closeMenu() { if(sidebar && overlay) { sidebar.classList.remove('open'); overlay.classList.remove('active'); } }
    if (navToggle) navToggle.addEventListener('click', openMenu);
    if (closeSidebar) closeSidebar.addEventListener('click', closeMenu);
    if (overlay) overlay.addEventListener('click', closeMenu);

    // --- 2. PASSWORD TOGGLES ---
    const eyeShow = `<svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>`;
    const eyeHide = `<svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.014-3.428M6.3 6.3A9.954 9.954 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411M3 3l18 18"/></svg>`;
    document.querySelectorAll('.password-toggle').forEach(btn => {
        btn.innerHTML = eyeShow;
        btn.addEventListener('click', function() {
            const input = this.previousElementSibling;
            if (input.type === 'password') {
                input.type = 'text';
                this.innerHTML = eyeHide;
            } else {
                input.type = 'password';
                this.innerHTML = eyeShow;
            }
        });
    });

    // --- 3. CHECKOUT LOGIC & DYNAMIC QR ---
    const fulfillmentRadios = document.querySelectorAll('input[name="fulfillment_type"]');
    const deliveryFields = document.getElementById('delivery-fields');
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    
    const gcashFields = document.getElementById('gcash-fields');
    const bankFields = document.getElementById('bank-fields');
    
    const summaryTotal = document.getElementById('final-total');
    const subtotalInput = document.getElementById('subtotal-val');
    
    // GCash Elements
    const gcashQrImage = document.getElementById('gcash-qr-image');
    const gcashQrAmount = document.getElementById('gcash-qr-amount');
    
    // Bank Elements
    const bankQrImage = document.getElementById('bank-qr-image');
    const bankQrAmount = document.getElementById('bank-qr-amount');
    
    // Inputs & Uploads
    const gcashRefInput = document.getElementById('gcash_ref_number');
    const gcashProofInput = document.getElementById('gcash_payment_proof');
    const bankRefInput = document.getElementById('bank_ref_number');
    const bankProofInput = document.getElementById('bank_payment_proof');

    // Merchant Info
    const GCASH_NUMBER = "09171234567";
    const BANK_NAME = "BPI";
    const BANK_ACC_NAME = "AVmar Bakery";
    const BANK_ACC_NUM = "1234-5678-90";

    function generateGCashQR(amount) {
        if (!gcashQrImage) return;
        const qrData = `GCash Payment\nMerchant: AVmar Bakery\nNumber: ${GCASH_NUMBER}\nAmount: PHP ${amount.toFixed(2)}`;
        gcashQrImage.src = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(qrData)}`;
        gcashQrAmount.textContent = '₱' + amount.toFixed(2);
    }

    function generateBankQR(amount) {
        if (!bankQrImage) return;
        const qrData = `Bank Transfer\nBank: ${BANK_NAME}\nAccount Name: ${BANK_ACC_NAME}\nAccount No: ${BANK_ACC_NUM}\nAmount: PHP ${amount.toFixed(2)}`;
        bankQrImage.src = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(qrData)}`;
        bankQrAmount.textContent = '₱' + amount.toFixed(2);
    }

     function updateCheckout() {
        if (!subtotalInput) return;
        
        const subtotal = parseFloat(subtotalInput.value) || 0;
        const isDelivery = document.querySelector('input[name="fulfillment_type"]:checked')?.value === 'delivery';
        const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;

        // Contact Phone: hidden when pickup + pay at the counter
        const contactPhoneField = document.getElementById('contact-phone-field');
        const contactPhoneInput = document.getElementById('contact_phone');
        if (contactPhoneField && contactPhoneInput) {
            const isPickupCounter = !isDelivery && paymentMethod === 'counter';
            contactPhoneField.style.display = isPickupCounter ? 'none' : '';
            contactPhoneInput.required = !isPickupCounter;
        }
        
        let currentTotal = subtotal;

        // 1. Delivery Logic
        if (isDelivery) {
            if(deliveryFields) deliveryFields.style.display = 'flex';
            const addr = document.getElementById('delivery_address');
            if(addr) addr.required = true;
            currentTotal += 50;
            if(summaryTotal) summaryTotal.textContent = '₱' + currentTotal.toFixed(2);
        } else {
            if(deliveryFields) deliveryFields.style.display = 'none';
            const addr = document.getElementById('delivery_address');
            if(addr) addr.required = false;
            if(summaryTotal) summaryTotal.textContent = '₱' + currentTotal.toFixed(2);
        }
        
        // 2. Payment Method Logic
        if (paymentMethod === 'gcash') {
            if(gcashFields) gcashFields.style.display = 'flex';
            if(bankFields) bankFields.style.display = 'none';
            
            if(gcashRefInput) { gcashRefInput.required = true; gcashRefInput.name = 'payment_ref_number'; }
            if(gcashProofInput) { gcashProofInput.required = true; gcashProofInput.name = 'payment_proof'; }
            
            if(bankRefInput) { bankRefInput.required = false; bankRefInput.name = 'payment_ref_number_unused'; }
            if(bankProofInput) { bankProofInput.required = false; bankProofInput.name = 'payment_proof_unused'; }
            
            generateGCashQR(currentTotal);
            
        } else if (paymentMethod === 'bank') {
            if(bankFields) bankFields.style.display = 'flex';
            if(gcashFields) gcashFields.style.display = 'none';
            
            if(bankRefInput) { bankRefInput.required = true; bankRefInput.name = 'payment_ref_number'; }
            if(bankProofInput) { bankProofInput.required = true; bankProofInput.name = 'payment_proof'; }
            
            if(gcashRefInput) { gcashRefInput.required = false; gcashRefInput.name = 'payment_ref_number_unused'; }
            if(gcashProofInput) { gcashProofInput.required = false; gcashProofInput.name = 'payment_proof_unused'; }
            
            generateBankQR(currentTotal);
            
        } else {
            if(gcashFields) gcashFields.style.display = 'none';
            if(bankFields) bankFields.style.display = 'none';
            
            if(gcashRefInput) { gcashRefInput.required = false; gcashRefInput.name = 'payment_ref_number_unused'; }
            if(gcashProofInput) { gcashProofInput.required = false; gcashProofInput.name = 'payment_proof_unused'; }
            if(bankRefInput) { bankRefInput.required = false; bankRefInput.name = 'payment_ref_number_unused'; }
            if(bankProofInput) { bankProofInput.required = false; bankProofInput.name = 'payment_proof_unused'; }
        }
    }

    if (fulfillmentRadios.length) fulfillmentRadios.forEach(r => r.addEventListener('change', updateCheckout));
    if (paymentRadios.length) paymentRadios.forEach(r => r.addEventListener('change', updateCheckout));
    updateCheckout();

    // --- 4. NEW FEATURE: QUICK VIEW MODAL ---
    const modal = document.getElementById('quickViewModal');
    const modalImg = document.getElementById('modalImg');
    const modalTitle = document.getElementById('modalTitle');
    const modalPrice = document.getElementById('modalPrice');
    const modalDesc = document.getElementById('modalDesc');
    const modalProductId = document.getElementById('modalProductId');
    const modalCsrf = document.getElementById('modalCsrf');

    if (modal) {
        document.querySelectorAll('.product-card').forEach(card => {
            card.addEventListener('click', function(e) {
                // Prevent modal from opening if clicking the Add to Cart button or form
                if(e.target.closest('form') || e.target.closest('.add-btn')) return;

                // Extract data from the card
                const title = this.querySelector('.product-title')?.textContent || 'Product';
                const price = this.querySelector('.product-price')?.textContent || '₱0.00';
                const imgSrc = this.querySelector('.product-image img')?.src || '';
                const category = this.querySelector('.product-category')?.textContent || 'Bakery Item';
                const productId = this.querySelector('input[name="product_id"]')?.value || '';
                const csrfToken = this.querySelector('input[name="csrf_token"]')?.value || '';

                // Populate modal
                modalImg.src = imgSrc;
                modalImg.style.display = imgSrc ? 'block' : 'none';
                modalTitle.textContent = title;
                modalPrice.textContent = price;
                modalDesc.textContent = `Freshly baked ${category.toLowerCase()} made with love. Perfect for a quick snack or a sweet treat.`;
                
                if(modalProductId) modalProductId.value = productId;
                if(modalCsrf) modalCsrf.value = csrfToken;

                // Show modal
                modal.classList.add('active');
            });
        });

        // Close Modal
        const closeModal = () => modal.classList.remove('active');
        document.getElementById('modalCloseBtn')?.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => { if(e.target === modal) closeModal(); });
    }

    // --- 5. NEW FEATURE: TOAST NOTIFICATIONS ---
    window.showToast = function(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `<svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> ${message}`;
        
        container.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 10);
        
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    // --- 6. AUTO-FADE ALERTS ---
    const notice = document.querySelector('.alert.success');
    if (notice) setTimeout(() => { notice.style.opacity = '0'; setTimeout(() => notice.remove(), 500); }, 4500);
});

    // --- 7. HERO SLIDESHOW LOGIC ---
        // --- 7. INTERACTIVE HERO SLIDESHOW ---
    const slideshowContainer = document.getElementById('heroSlideshow');
    const slides = document.querySelectorAll('.slide');
    const dots = document.querySelectorAll('.slideshow-dots .dot');
    const prevBtn = document.getElementById('slidePrev');
    const nextBtn = document.getElementById('slideNext');
    
    if (slideshowContainer && slides.length > 0) {
        let currentSlide = 0;
        let slideInterval;
        let startX = 0;
        let endX = 0;

        function showSlide(index) {
            // Loop around
            if (index >= slides.length) index = 0;
            if (index < 0) index = slides.length - 1;

            slides.forEach(s => s.classList.remove('active'));
            dots.forEach(d => d.classList.remove('active'));
            
            slides[index].classList.add('active');
            if (dots[index]) dots[index].classList.add('active');
            
            currentSlide = index;
        }

        function nextSlide() { showSlide(currentSlide + 1); }
        function prevSlide() { showSlide(currentSlide - 1); }

        function startAutoPlay() {
            clearInterval(slideInterval);
            slideInterval = setInterval(nextSlide, 5000);
        }

        function resetAutoPlay() {
            clearInterval(slideInterval);
            slideInterval = setInterval(nextSlide, 5000);
        }

        // 1. Arrow Button Logic
        if (nextBtn) nextBtn.addEventListener('click', () => { nextSlide(); resetAutoPlay(); });
        if (prevBtn) prevBtn.addEventListener('click', () => { prevSlide(); resetAutoPlay(); });

        // 2. Dot Click Logic
        dots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                showSlide(index);
                resetAutoPlay();
            });
        });

        // 3. Swipe / Drag Logic (Touch & Mouse)
        slideshowContainer.addEventListener('touchstart', e => {
            startX = e.touches[0].clientX;
        }, { passive: true });

        slideshowContainer.addEventListener('touchend', e => {
            endX = e.changedTouches[0].clientX;
            handleSwipe();
        }, { passive: true });

        // Desktop dragging
        let isDragging = false;
        slideshowContainer.addEventListener('mousedown', e => {
            isDragging = true;
            startX = e.clientX;
        });

        slideshowContainer.addEventListener('mouseup', e => {
            if (!isDragging) return;
            isDragging = false;
            endX = e.clientX;
            handleSwipe();
        });

        slideshowContainer.addEventListener('mouseleave', () => {
            isDragging = false; // Cancel drag if mouse leaves the element
        });

        function handleSwipe() {
            const threshold = 50; // Minimum swipe distance in pixels
            const diff = startX - endX;

            if (diff > threshold) {
                nextSlide(); // Swiped Left
                resetAutoPlay();
            } else if (diff < -threshold) {
                prevSlide(); // Swiped Right
                resetAutoPlay();
            }
        }

        // Start auto-play on load
        startAutoPlay();
    }

        // Click on dots to navigate
        dots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                clearInterval(slideInterval);
                showSlide(index);
                slideInterval = setInterval(nextSlide, 5000);
            });
        });
    
        