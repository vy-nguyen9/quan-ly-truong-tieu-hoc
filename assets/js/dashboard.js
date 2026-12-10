document.addEventListener("DOMContentLoaded", function () {
    // 1. Đồng hồ & Ngày tháng
    function updateClock() {
        const now = new Date();
        const timeStr = now.toLocaleTimeString("vi-VN", { hour12: false });
        const days = ["Chủ nhật", "Thứ Hai", "Thứ Ba", "Thứ Tư", "Thứ Năm", "Thứ Sáu", "Thứ Bảy"];
        const dateStr = `${days[now.getDay()]}, ${now.getDate()} tháng ${now.getMonth() + 1}, ${now.getFullYear()}`;

        const clockEl = document.getElementById("clock");
        const dateEl = document.getElementById("currentDateFull");
        if (clockEl) clockEl.innerText = timeStr;
        if (dateEl) dateEl.innerText = dateStr;
    }
    setInterval(updateClock, 1000);
    updateClock();

    // 2. Banner bầu trời theo thời gian thực
    function updateSkyByTime() {
        const banner = document.getElementById("skyBanner");
        const bodyEl = document.getElementById("celestialBody");
        if (!banner || !bodyEl) return;

        const now = new Date();
        const hour = now.getHours() + now.getMinutes() / 60;
        banner.classList.remove("sky-dawn", "sky-day", "sky-sunset", "sky-night");

        let progress = 0.5;
        if (hour >= 5 && hour < 18.5) {
            progress = (hour - 5) / (18.5 - 5);
            if (hour < 8) banner.classList.add("sky-dawn");
            else if (hour < 16.5) banner.classList.add("sky-day");
            else banner.classList.add("sky-sunset");
        } else {
            banner.classList.add("sky-night");
            const nightHour = hour >= 18.5 ? hour - 18.5 : hour + 5.5;
            progress = nightHour / 10.5;
        }

        const posX = 46 + progress * 31;
        const posY = 22 + 54 * Math.pow(2 * progress - 1, 2);
        bodyEl.style.left = posX.toFixed(1) + "%";
        bodyEl.style.top = posY.toFixed(1) + "%";
    }
    updateSkyByTime();
    setInterval(updateSkyByTime, 60000);

    // 3. Calendar Widget
    const calendarDays = document.getElementById("calendarDays");
    const monthYear = document.getElementById("monthYear");
    const prevMonth = document.getElementById("prevMonth");
    const nextMonth = document.getElementById("nextMonth");
    const btnTodayCal = document.getElementById("btnTodayCal");

    let date = new Date();
    let currentMonth = date.getMonth();
    let currentYear = date.getFullYear();

    function renderCalendar(month, year) {
        if (!calendarDays) return;

        calendarDays.innerHTML = "";
        const months = [
            "Tháng 1", "Tháng 2", "Tháng 3", "Tháng 4", "Tháng 5", "Tháng 6",
            "Tháng 7", "Tháng 8", "Tháng 9", "Tháng 10", "Tháng 11", "Tháng 12"
        ];
        monthYear.innerText = `${months[month]} - ${year}`;

        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const daysInPrevMonth = new Date(year, month, 0).getDate();
        const startDayIndex = firstDay === 0 ? 6 : firstDay - 1;

        for (let i = startDayIndex; i > 0; i--) {
            const div = document.createElement("div");
            div.className = "cal-date muted";
            div.innerText = daysInPrevMonth - i + 1;
            calendarDays.appendChild(div);
        }

        const today = new Date();
        for (let i = 1; i <= daysInMonth; i++) {
            const div = document.createElement("div");
            div.className = "cal-date";
            if (i === today.getDate() && month === today.getMonth() && year === today.getFullYear()) {
                div.classList.add("active");
            }
            div.innerText = i;
            calendarDays.appendChild(div);
        }

        const totalCells = startDayIndex + daysInMonth;
        const nextMonthDays = 42 - totalCells;
        for (let i = 1; i <= nextMonthDays; i++) {
            const div = document.createElement("div");
            div.className = "cal-date muted";
            div.innerText = i;
            calendarDays.appendChild(div);
        }
    }

    if (prevMonth && nextMonth) {
        prevMonth.addEventListener("click", () => {
            currentMonth--;
            if (currentMonth < 0) { currentMonth = 11; currentYear--; }
            renderCalendar(currentMonth, currentYear);
        });

        nextMonth.addEventListener("click", () => {
            currentMonth++;
            if (currentMonth > 11) { currentMonth = 0; currentYear++; }
            renderCalendar(currentMonth, currentYear);
        });

        if (btnTodayCal) {
            btnTodayCal.addEventListener("click", () => {
                const now = new Date();
                currentMonth = now.getMonth();
                currentYear = now.getFullYear();
                renderCalendar(currentMonth, currentYear);
            });
        }

        renderCalendar(currentMonth, currentYear);
    }
});