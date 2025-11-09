// Enhanced dashboard functionality
document.addEventListener("DOMContentLoaded", function () {
  // Animate progress bars
  const progressBars = document.querySelectorAll(".progress-fill");
  progressBars.forEach((bar) => {
    const width = bar.style.width;
    bar.style.width = "0";
    setTimeout(() => {
      bar.style.width = width;
    }, 500);
  });

  // Add hover effects to transaction items
  const transactionItems = document.querySelectorAll(".transaction-item");
  transactionItems.forEach((item) => {
    item.addEventListener("mouseenter", function () {
      this.style.transform = "translateX(5px)";
    });
    item.addEventListener("mouseleave", function () {
      this.style.transform = "translateX(0)";
    });
  });

  // Update current time
  function updateTime() {
    const now = new Date();
    const options = {
      weekday: "long",
      year: "numeric",
      month: "long",
      day: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    };
    const timeElement = document.querySelector(".current-date");
    if (timeElement) {
      timeElement.textContent = now.toLocaleDateString("en-US", options);
    }
  }

  updateTime();
  setInterval(updateTime, 60000);

  // Add confetti effect when balance is positive
  const balanceAmount = document.querySelector(".balance-amount");
  if (balanceAmount) {
    const balance = parseFloat(balanceAmount.textContent.replace(/[$,]/g, ""));
    if (balance > 1000) {
      balanceAmount.style.animation = "pulse 2s infinite";
    }
  }
});

// Add this to your CSS for the pulse animation
const pulseAnimation = `
@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}
`;

// Inject the animation
const style = document.createElement("style");
style.textContent = pulseAnimation;
document.head.appendChild(style);
