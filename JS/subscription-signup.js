// ===============================
// FINDORAA SUBSCRIPTION SYSTEM
// CLEAN VERSION (FIXED)
// ===============================

document.addEventListener("DOMContentLoaded", function () {

  const form = document.getElementById("subscriptionForm");
  const submitBtn = document.getElementById("submitBtn");
  const btnText = submitBtn.querySelector(".btn-text");
  const btnLoader = document.getElementById("btnLoader");

  // ===============================
  // INPUTS
  // ===============================
  const companyNameInput = document.getElementById("companyName");
  const emailInput = document.getElementById("email");
  const phoneInput = document.getElementById("phone");
  
  const addressInput = document.getElementById("address");
  const cityInput = document.getElementById("city");
  const countryInput = document.getElementById("country");
  const descriptionInput = document.getElementById("description");

  // Payment
  const paymentRadios = document.querySelectorAll('input[name="paymentMethod"]');
  const creditCardFields = document.getElementById("creditCardFields");
  const alternatePaymentMessage = document.getElementById("alternatePaymentMessage");

  const cardNumberInput = document.getElementById("cardNumber");
  const expiryDateInput = document.getElementById("expiryDate");
  const cvvInput = document.getElementById("cvv");
  const cardholderNameInput = document.getElementById("cardholderName");

  // Preview
  const creditCardPreview = document.getElementById("creditCardPreview");
  const displayCardNumber = document.getElementById("displayCardNumber");
  const displayCardholderName = document.getElementById("displayCardholderName");
  const displayExpiry = document.getElementById("displayExpiry");

  // ===============================
  // INIT PLAN & ANIMATIONS
  // ===============================
  initializePlan();
  generateSparks();

  function generateSparks() {
    const sparkTexts = document.querySelectorAll(".spark-glow-text");
    sparkTexts.forEach((el) => {
      // Create 5 sparks for each element
      for (let i = 0; i < 5; i++) {
        const spark = document.createElement("div");
        spark.className = "spark";
        
        // Randomize position and flight path
        const left = Math.random() * 100;
        const top = Math.random() * 100;
        const tx = (Math.random() - 0.5) * 40 + "px";
        const ty = (Math.random() - 0.5) * 40 - 20 + "px";
        const delay = Math.random() * 2 + "s";
        
        spark.style.left = left + "%";
        spark.style.top = top + "%";
        spark.style.setProperty("--tx", tx);
        spark.style.setProperty("--ty", ty);
        spark.style.animationDelay = delay;
        
        el.appendChild(spark);
      }
    });
  }

  // ===============================
  // PAYMENT SWITCH
  // ===============================
  paymentRadios.forEach((radio) => {
    radio.addEventListener("change", function () {
      if (this.value === "credit-card") {
        creditCardFields.style.display = "block";
        creditCardPreview.style.display = "block";
        alternatePaymentMessage.style.display = "none";
      } else {
        creditCardFields.style.display = "none";
        creditCardPreview.style.display = "none";
        alternatePaymentMessage.style.display = "block";
      }
    });
  });

  // ===============================
  // CARD INPUT UX
  // ===============================
  cardNumberInput.addEventListener("input", function () {
    let value = this.value.replace(/\s/g, "");
    let formatted = value.replace(/(.{4})/g, "$1 ").trim();
    this.value = formatted;
    updateCardPreview();
    
    // Trigger typing animation reliably using Web Animations API
    displayCardNumber.animate([
      { transform: 'scale(1)', textShadow: 'none', color: '#fff' },
      { transform: 'scale(1.05)', textShadow: '0 0 10px #f1c40f, 0 0 20px #d4af37', color: '#f1c40f' },
      { transform: 'scale(1)', textShadow: 'none', color: '#fff' }
    ], {
      duration: 300,
      easing: 'ease-out'
    });
  });

  expiryDateInput.addEventListener("input", function () {
    let value = this.value.replace(/\D/g, "");
    if (value.length >= 2) {
      value = value.slice(0, 2) + "/" + value.slice(2, 4);
    }
    this.value = value;
    updateCardPreview();
  });

  cvvInput.addEventListener("input", function () {
    this.value = this.value.replace(/\D/g, "");
  });

  cardholderNameInput.addEventListener("input", updateCardPreview);

  // ===============================
  // FORM SUBMIT
  // ===============================
  form.addEventListener("submit", async function (e) {
    e.preventDefault();

    clearAllErrors();

    if (!validateForm()) return;

    submitBtn.disabled = true;
    btnText.style.display = "none";
    btnLoader.style.display = "flex";

    const urlParams = new URLSearchParams(window.location.search);
    const billing = urlParams.get('billing') || 'monthly';

    const payload = {
      company_name: companyNameInput.value.trim(),
      email: emailInput.value.trim(),
      phone: phoneInput.value.trim(),
      address: addressInput ? addressInput.value.trim() : "",
      city: cityInput ? cityInput.value.trim() : "",
      country: countryInput ? countryInput.value.trim() : "",
      description: descriptionInput ? descriptionInput.value.trim() : "",
      plan_id: getSelectedPlanId(),
      billing_cycle: billing
    };

    try {
      const res = await fetch("http://localhost/Findoraa-crm/api/company/register.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json"
        },
        body: JSON.stringify(payload)
      });

      const data = await res.json();

      console.log("REGISTER RESPONSE:", data); // 🔥 مهم جدًا

      if (data.success) {

          // 👇 أهم إضافة هنا
          if (data.data && data.data.email_sent) {
            alert("✅ Email sent successfully. Check your inbox");
          } else {
            alert("⚠️ Account created BUT email not sent (check mail config)");
          }

          form.style.display = "none";
          document.getElementById("successMessage").style.display = "block";

          setTimeout(() => {
            window.location.href = "login.html";
          }, 2500);

              } else {
            alert(data.message || "Registration failed");
          }

        } catch (err) {
          console.error("FETCH ERROR:", err);
          alert("Server error. Try again later.");
        } finally {
          submitBtn.disabled = false;
          btnText.style.display = "block";
          btnLoader.style.display = "none";
        }
      }); // 👈 دي أهم قفلة كانت ناقصة

  // ===============================
  // VALIDATION
  // ===============================
  function validateForm() {
    let valid = true;

    if (!validateRequired(companyNameInput, "companyNameError", "Company name required")) valid = false;
    if (!validateEmail(emailInput, "emailError")) valid = false;
    if (!validateRequired(phoneInput, "phoneError", "Phone required")) valid = false;

    const payment = document.querySelector('input[name="paymentMethod"]:checked').value;

    if (payment === "credit-card") {
      if (!validateCardNumber()) valid = false;
      if (!validateExpiryDate()) valid = false;
      if (!validateCVV()) valid = false;
      if (!validateRequired(cardholderNameInput, "cardholderNameError", "Cardholder required")) valid = false;
    }

    if (!validateTerms()) valid = false;

    return valid;
  }

  function validateRequired(input, errorId, msg) {
    if (!input.value.trim()) {
      showError(errorId, msg);
      return false;
    }
    return true;
  }

  function validateEmail(input, errorId) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!re.test(input.value)) {
      showError(errorId, "Invalid email");
      return false;
    }
    return true;
  }

  function validateCardNumber() {
    const num = cardNumberInput.value.replace(/\s/g, "");
    if (num.length < 13) {
      showError("cardNumberError", "Invalid card");
      return false;
    }
    return true;
  }

  function validateExpiryDate() {
    if (!/^\d{2}\/\d{2}$/.test(expiryDateInput.value)) {
      showError("expiryDateError", "Invalid expiry");
      return false;
    }
    return true;
  }

  function validateCVV() {
    if (!/^\d{3,4}$/.test(cvvInput.value)) {
      showError("cvvError", "Invalid CVV");
      return false;
    }
    return true;
  }

  function validateTerms() {
    const agree = document.getElementById("agreeTerms");
    if (!agree.checked) {
      showError("agreeTermsError", "Accept terms");
      return false;
    }
    return true;
  }

  function showError(id, msg) {
    const el = document.getElementById(id);
    if (el) el.textContent = msg;
  }

  function clearAllErrors() {
    document.querySelectorAll(".error-message").forEach(el => el.textContent = "");
  }

  // ===============================
  // PLAN
  // ===============================
  function getSelectedPlanId() {
    const params = new URLSearchParams(window.location.search);
    const plan = params.get('plan') || 'pro';
    
    if (plan === 'basic') return 1;
    if (plan === 'pro') return 2;
    if (plan === 'enterprise') return 3;
    
    // Fallback logic if URL param is missing
    const name = document.getElementById("planName").textContent.toLowerCase();
    if (name.includes("basic")) return 1;
    if (name.includes("pro")) return 2;
    if (name.includes("enterprise")) return 3;
    return 2;
  }

  function initializePlan() {
    const params = new URLSearchParams(window.location.search);
    const plan = params.get('plan') || 'pro';
    const billing = params.get('billing') || 'monthly'; // 'monthly' or 'yearly'
    
    const planNameEl = document.getElementById("planName");
    const planPriceEl = document.getElementById("planPrice");
    const planPeriodEl = document.getElementById("planPeriod");
    const totalPriceEl = document.getElementById("totalPrice");
    const summaryPlanNameEl = document.getElementById("summaryPlanName");
    const summaryBillingCycleEl = document.getElementById("summaryBillingCycle");
    const planDescriptionEl = document.getElementById("planDescription");
    const featuresListEl = document.getElementById("featuresList");

    const isYearly = billing === 'yearly';
    
    if (planPeriodEl) planPeriodEl.textContent = isYearly ? "/year" : "/month";
    if (summaryBillingCycleEl) summaryBillingCycleEl.textContent = isYearly ? "Yearly" : "Monthly";

    if (plan === 'basic') {
      planNameEl.textContent = "Basic Plan";
      planPriceEl.textContent = isYearly ? "EGP 4320" : "EGP 450";
      totalPriceEl.textContent = isYearly ? "EGP 4320.00" : "EGP 450.00";
      if (summaryPlanNameEl) summaryPlanNameEl.textContent = "Basic Plan";
      if (planDescriptionEl) planDescriptionEl.textContent = "Great for small teams • 10 listings • Standard support";
      if (featuresListEl) featuresListEl.innerHTML = "<li>✓ Great for small teams</li><li>✓ 10 listings</li><li>✓ Standard support</li>";
    } else if (plan === 'enterprise') {
      planNameEl.textContent = "Enterprise Plan";
      planPriceEl.textContent = "Contact Sales";
      totalPriceEl.textContent = "Custom";
      if (summaryPlanNameEl) summaryPlanNameEl.textContent = "Enterprise Plan";
      if (planDescriptionEl) planDescriptionEl.textContent = "Custom solutions • Unlimited listings • Dedicated manager";
      if (featuresListEl) featuresListEl.innerHTML = "<li>✓ Custom solutions</li><li>✓ Unlimited listings</li><li>✓ Dedicated manager</li>";
    } else {
      planNameEl.textContent = "Pro Plan";
      planPriceEl.textContent = isYearly ? "EGP 13920" : "EGP 1450";
      totalPriceEl.textContent = isYearly ? "EGP 13920.00" : "EGP 1450.00";
      if (summaryPlanNameEl) summaryPlanNameEl.textContent = "Pro Plan";
      if (planDescriptionEl) planDescriptionEl.textContent = "Unlimited projects • 50 listings • Priority support";
      if (featuresListEl) featuresListEl.innerHTML = "<li>✓ Unlimited projects</li><li>✓ 50 listings</li><li>✓ Priority support</li>";
    }
  }

  // ===============================
  // CARD PREVIEW
  // ===============================
  function updateCardPreview() {
    displayCardNumber.textContent = cardNumberInput.value || "•••• •••• •••• ••••";
    displayExpiry.textContent = expiryDateInput.value || "MM/YY";
    displayCardholderName.textContent =
      (cardholderNameInput.value || "YOUR NAME").toUpperCase();
  }

});