// UC-14 Thống kê công việc (14.1 theo môn học, 14.2 theo tuần / tháng)
(function () {
  "use strict";
  const { api, run, esc, addDays, mondayOf, formatDate } = SSTMS;
  const $ = (id) => document.getElementById(id);

  let offset = 0; // 0 = kỳ hiện tại, -1 = kỳ trước, +1 = kỳ sau
  let loadCount = 0;

  function getPeriod() {
    const range = $("stat-range").value;
    if (range === "week") {
      const from = addDays(mondayOf(SSTMS.today), offset * 7);
      const to = addDays(from, 6);
      return { from, to, label: `Tuần ${formatDate(from)} – ${formatDate(to)}` };
    }
    if (range === "month") {
      const [y, m] = SSTMS.today.split("-").map(Number);
      const index = y * 12 + (m - 1) + offset;
      const month = `${Math.floor(index / 12)}-${String((index % 12) + 1).padStart(2, "0")}`;
      const nextMonth = addDays(`${month}-28`, 4).slice(0, 7);
      const label = month.split("-").reverse().join("/");
      return { from: `${month}-01`, to: addDays(`${nextMonth}-01`, -1), label: `Tháng ${label}` };
    }
    return { from: "", to: "", label: "Toàn bộ thời gian" };
  }

  async function load() {
    const { from, to, label } = getPeriod();
    $("stat-period-label").textContent = label;
    $("stat-prev").disabled = $("stat-next").disabled = !from;

    const turn = ++loadCount;
    const params = new URLSearchParams({ from, to, subject: $("stat-subject").value });
    const { summary, bySubject } = await api(`api/thong-ke.php?${params}`);
    if (turn !== loadCount) return;
    render(summary, bySubject);
  }

  function render(sum, bySubject) {
    const hasData = sum.total > 0;
    $("stat-empty").classList.toggle("is-visible", !hasData);
    $("stat-content").hidden = !hasData;
    if (!hasData) return;

    const percent = (part, total) => Math.round((part / total) * 100);
    const rate = percent(sum.done, sum.total);
    const max = Math.max(sum.done, sum.progress, sum.pending);

    ["total", "done", "progress", "pending", "overdue"].forEach((key) => ($(`stat-${key}`).textContent = sum[key]));
    ["done", "progress", "pending"].forEach((key) => {
      $(`bar-${key}`).style.width = `${percent(sum[key], max)}%`;
      $(`bar-${key}-val`).textContent = sum[key];
    });
    $("stat-rate-label").textContent = `${rate}%`;
    $("stat-progress-fill").style.width = `${rate}%`;
    $("stat-progress-bar").setAttribute("aria-valuenow", rate);
    $("stat-summary-note").textContent = `Hoàn thành ${sum.done}/${sum.total} công việc.`;

    $("stat-subject-tbody").innerHTML = bySubject
      .map(
        (r) => `
        <tr style="cursor:default;">
          <td><strong>${esc(r.name)}</strong></td>
          <td>${r.total}</td>
          <td class="status-done">${r.done}</td>
          <td style="color:#1d4ed8; font-weight:600;">${r.progress}</td>
          <td>${r.pending}</td>
          <td><strong>${percent(r.done, r.total)}%</strong></td>
        </tr>`
      )
      .join("");
  }

  const step = (n) => {
    offset += n;
    run(load);
  };
  $("stat-prev").addEventListener("click", () => step(-1));
  $("stat-next").addEventListener("click", () => step(1));
  $("stat-subject").addEventListener("change", () => run(load));
  $("stat-range").addEventListener("change", () => {
    offset = 0;
    run(load);
  });

  run(load);
})();
