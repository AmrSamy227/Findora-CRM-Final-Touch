// JS/common.js - Global Theme and Language Controller
(function() {
    // 1. Event Listeners Setup
    const setupGlobalInteractions = () => {
        // Theme Toggle Logic
        const themeBtn = document.getElementById("themeToggle");
        if (themeBtn) {
            themeBtn.addEventListener("click", () => {
                const isLight = document.documentElement.classList.toggle("light-theme");
                const newTheme = isLight ? "light" : "dark";
                localStorage.setItem("theme", newTheme);
                updateThemeIcon(newTheme);
                window.dispatchEvent(new CustomEvent("themeChanged", { detail: { theme: newTheme } }));
            });
            updateThemeIcon(localStorage.getItem("theme") || "dark");
        }

        // Language Toggle Logic
        const langBtn = document.getElementById("langToggle");
        if (langBtn) {
            const currentLang = localStorage.getItem("lang") || "en";
            langBtn.innerText = currentLang === "ar" ? "EN" : "AR";
            langBtn.addEventListener("click", () => {
                const nextLang = (localStorage.getItem("lang") || "en") === "en" ? "ar" : "en";
                localStorage.setItem("lang", nextLang);
                location.reload();
            });
        }
    };

    const updateThemeIcon = (theme) => {
        const icon = document.getElementById("themeIcon");
        if (icon) icon.className = (theme === "light") ? "fas fa-sun" : "fas fa-moon";
    };

    // 2. Localization Engine
    const translations = {
        en: {
            dashboard: "Dashboard",
            properties: "Properties",
            clients: "Clients",
            hr: "HR",
            search: "Search",
            reports: "Reports",
            logout: "Logout",
            profile: "Profile",
            command_center: "Command Center",
            live_insights: "Live insights from your real estate portfolio.",
            new_project: "New Project",
            import: "Import",
            projects: "Projects",
            total_units: "Total Units",
            units_sold: "Units Sold",
            reserved: "Reserved",
            top_listings: "Top Listings",
            sales_revenue: "Sales Revenue",
            portfolio_projects: "Portfolio Projects",
            performance: "Performance",
            activities: "Activities",
            latest_alerts: "Latest Alerts",
            see_more: "See all",
            last_6_months: "Last 6 Months",
            no_projects: "No projects found.",
            no_units: "No units found in this category.",
            mixed_units: "Mixed Units",
            units: "Units",
            available: "Available",
            sold: "Sold",
            check_units: "Check Units",
            type: "Type",
            area: "Area",
            rooms: "Rooms",
            baths: "Baths",
            project_details: "Project Details",
            image_url: "Image URL",
            save_project: "Save Project",
            contacts: "Contacts",
            add_clients: "Add Clients",
            import_excel: "Import from Excel",
            number: "Number",
            agent: "Agent",
            last_contact: "Last Contact",
            notes: "Notes",
            actions: "Actions",
            hr_dashboard: "HR Dashboard",
            total_employees: "Total Employees",
            total_deals: "Total Deals",
            total_revenue: "Total Revenue",
            active_agents: "Active Agents",
            agent_leaderboard: "Agent Leaderboard"
        },
        ar: {
            dashboard: "لوحة التحكم",
            properties: "العقارات",
            clients: "العملاء",
            hr: "الموارد البشرية",
            search: "البحث",
            reports: "التقارير",
            logout: "تسجيل الخروج",
            profile: "الملف الشخصي",
            command_center: "مركز القيادة",
            live_insights: "رؤى مباشرة من محفظتك العقارية.",
            new_project: "مشروع جديد",
            import: "استيراد",
            projects: "المشاريع",
            total_units: "إجمالي الوحدات",
            units_sold: "الوحدات المباعة",
            reserved: "محجوز",
            top_listings: "أعلى القوائم",
            sales_revenue: "إيرادات المبيعات",
            portfolio_projects: "محفظة المشاريع",
            performance: "الأداء",
            activities: "الأنشطة",
            latest_alerts: "أحدث التنبيهات",
            see_more: "عرض الكل",
            last_6_months: "آخر 6 أشهر",
            no_projects: "لم يتم العثور على مشاريع.",
            no_units: "لم يتم العثور على وحدات في هذه الفئة.",
            mixed_units: "وحدات متنوعة",
            units: "وحدات",
            available: "متاح",
            sold: "مباع",
            check_units: "تحقق من الوحدات",
            type: "النوع",
            area: "المساحة",
            rooms: "الغرف",
            baths: "الحمامات",
            project_details: "تفاصيل المشروع",
            name: "الاسم",
            location: "الموقع",
            description: "الوصف",
            image_url: "رابط الصورة",
            save_project: "حفظ المشروع",
            contacts: "جهات الاتصال",
            add_clients: "إضافة عملاء",
            import_excel: "استيراد من إكسل",
            number: "الرقم",
            agent: "الوكيل",
            last_contact: "آخر تواصل",
            notes: "ملاحظات",
            actions: "إجراءات",
            hr_dashboard: "لوحة تحكم الموارد البشرية",
            total_employees: "إجمالي الموظفين",
            total_deals: "إجمالي الصفقات",
            total_revenue: "إجمالي الإيرادات",
            active_agents: "الوكلاء النشطون",
            agent_leaderboard: "قائمة المتصدرين"
        }
    };

    const runLocalization = () => {
        const lang = localStorage.getItem("lang") || "en";
        document.documentElement.setAttribute("lang", lang);
        document.documentElement.setAttribute("dir", lang === "ar" ? "rtl" : "ltr");
        const t = translations[lang];
        if (!t) return;
        document.querySelectorAll("[data-i18n]").forEach(el => {
            const key = el.getAttribute("data-i18n");
            if (t[key]) el.innerText = t[key];
        });
    };

    // Run on startup
    document.addEventListener("DOMContentLoaded", () => {
        runLocalization();
        setupGlobalInteractions();
    });
})();
