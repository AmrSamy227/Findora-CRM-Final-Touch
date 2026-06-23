

let selectedPlanId = null;
let availablePlans = [];

document.addEventListener("DOMContentLoaded", function () {
  loadPlans();
  attachEventListeners();
  checkAndPreSelectPlan();
});

function checkAndPreSelectPlan() {
  const urlParams = new URLSearchParams(window.location.search);
  const planId = urlParams.get("plan");

  if (planId && /^\d+$/.test(planId)) {
    const planIdNum = parseInt(planId);
    if (availablePlans.find((p) => p.id === planIdNum)) {
      selectPlan(
        planIdNum,
        availablePlans.find((p) => p.id === planIdNum).name,
      );

      setTimeout(() => {
        const formSection = document.querySelector(".form-section");
        if (formSection) {
          formSection.scrollIntoView({ behavior: "smooth", block: "center" });
        }
      }, 300);
    }
  }
}

function loadPlans() {

  availablePlans = [
    {
      id: 1,
      name: "Basic",
      price: 29.99,
      max_users: 3,
      max_projects: 5,
      features: [
        "Up to 3 users",
        "Up to 5 projects",
        "Basic reporting",
        "Email support",
      ],
    },
    {
      id: 2,
      name: "Pro",
      price: 79.99,
      max_users: 10,
      max_projects: 25,
      features: [
        "Up to 10 users",
        "Up to 25 projects",
        "Advanced reporting",
        "Priority support",
        "Custom branding",
      ],
    },
    {
      id: 3,
      name: "Enterprise",
      price: 199.99,
      max_users: 50,
      max_projects: 100,
      features: [
        "Up to 50 users",
        "Up to 100 projects",
        "Full-featured reporting",
        "24/7 phone support",
        "Custom integration",
        "Dedicated account manager",
      ],
    },
  ];

  renderPlans();
}

function renderPlans() {
  const container = document.getElementById("plansContainer");
  container.innerHTML = "";

  availablePlans.forEach((plan) => {
    const planCard = document.createElement("div");
    planCard.className = "plan-card";
    planCard.dataset.planId = plan.id;

    let featuresHtml = plan.features
      .map((feature) => `<li>${escapeHtml(feature)}</li>`)
      .join("");

    planCard.innerHTML = `
            <div class="plan-name">${escapeHtml(plan.name)}</div>
            <div class="plan-price">$${plan.price.toFixed(2)}<small>/month</small></div>
            <ul class="plan-features">
                ${featuresHtml}
            </ul>
        `;

    planCard.addEventListener("click", function () {
      selectPlan(plan.id, plan.name);
    });

    container.appendChild(planCard);
  });
}

function selectPlan(planId, planName) {
  selectedPlanId = planId;

  document.querySelectorAll(".plan-card").forEach((card) => {
    card.classList.remove("selected");
  });

  document
    .querySelector(`[data-plan-id="${planId}"]`)
    .classList.add("selected");

  const hiddenInput = document.getElementById("selectedPlan");
  if (hiddenInput) {
    hiddenInput.value = planId;
  }

  console.log(`Selected plan: ${planName} (ID: ${planId})`);
}

function attachEventListeners() {
  const form = document.getElementById("signupForm");
  const submitBtn = document.getElementById("submitBtn");

  submitBtn.addEventListener("click", handleSubmit);

  const cardNumber = document.getElementById("cardNumber");
  if (cardNumber) {
    cardNumber.addEventListener("input", formatCardNumber);
  }

  const cardExpiry = document.getElementById("cardExpiry");
  if (cardExpiry) {
    cardExpiry.addEventListener("input", formatCardExpiry);
  }
}

function formatCardNumber(e) {
  let value = e.target.value.replace(/\s/g, "");
  let formatted = value.replace(/(\d{4})/g, "$1 ").trim();
  e.target.value = formatted;
}

function formatCardExpiry(e) {
  let value = e.target.value.replace(/\D/g, "");
  if (value.length >= 2) {
    value = value.substring(0, 2) + "/" + value.substring(2, 4);
  }
  e.target.value = value;
}

async function handleSubmit(e) {
  e.preventDefault();

  hideAlert("success");
  hideAlert("danger");

  if (!selectedPlanId) {
    showAlert("danger", "Please select a subscription plan");
    return;
  }

  const companyName = document.getElementById("companyName").value.trim();
  const email = document.getElementById("email").value.trim();
  const phone = document.getElementById("phone").value.trim();

  if (!companyName || companyName.length < 2) {
    showAlert("danger", "Company name is required (min 2 characters)");
    return;
  }

  if (!email || !validateEmail(email)) {
    showAlert("danger", "Valid email address is required");
    return;
  }

  if (!phone) {
    showAlert("danger", "Phone number is required");
    return;
  }

  const selectedPlan = availablePlans.find((p) => p.id === selectedPlanId);
  const planName = selectedPlan ? selectedPlan.name : "";

  const submitBtn = document.getElementById("submitBtn");
  submitBtn.disabled = true;
  submitBtn.classList.add("loading");

  try {

    const response = await fetch("api/company/register.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        company_name: companyName,
        email: email,
        phone: phone,
        plan_id: selectedPlanId,
        plan_name: planName,
      }),
    });

    const data = await response.json();

    if (data.success) {

      showAlert(
        "success",
        data.message ||
          "Your account has been created. Please check your email for login credentials.",
      );

      document.getElementById("signupForm").reset();
      document.getElementById("paymentForm").reset();
      document.querySelectorAll(".plan-card").forEach((card) => {
        card.classList.remove("selected");
      });
      selectedPlanId = null;

      setTimeout(() => {
        window.location.href = "login.html";
      }, 3000);
    } else {
      showAlert(
        "danger",
        data.message || "Failed to create account. Please try again.",
      );
    }
  } catch (error) {
    console.error("Signup error:", error);
    showAlert("danger", "An error occurred. Please try again.");
  } finally {

    submitBtn.disabled = false;
    submitBtn.classList.remove("loading");
  }
}

function showAlert(type, message) {
  const alertId = type === "success" ? "successAlert" : "errorAlert";
  const alert = document.getElementById(alertId);

  if (type === "danger") {
    const errorMessage = document.getElementById("errorMessage");
    if (errorMessage) {
      errorMessage.textContent = message;
    }
  } else if (type === "success") {
    alert.textContent = message;
  }

  alert.classList.add("show");
  alert.scrollIntoView({ behavior: "smooth", block: "start" });
}

function hideAlert(type) {
  const alertId = type === "success" ? "successAlert" : "errorAlert";
  const alert = document.getElementById(alertId);
  alert.classList.remove("show");
}

function validateEmail(email) {
  const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return re.test(email);
}

function escapeHtml(text) {
  const map = {
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#039;",
  };
  return text.replace(/[&<>"']/g, (m) => map[m]);
}
