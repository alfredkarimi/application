document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('bursaryForm');
  const locationSelect = document.getElementById('location');
  const wardSelect = document.getElementById('ward');
  const submitBtn = document.getElementById('submitBtn');
  const statusMessage = document.getElementById('statusMessage');
  const downloadPanel = document.getElementById('downloadPanel');
  const downloadBtn = document.getElementById('downloadBtn');
  let submittedData = null;

  const today = new Date();
  const localToday = new Date(today.getTime() - today.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  document.getElementById('date').value = localToday;
  document.getElementById('date').max = localToday;

  locationSelect.addEventListener('change', () => {
    wardSelect.disabled = !locationSelect.value;
    if (!locationSelect.value) {
      wardSelect.value = '';
      wardSelect.options[0].textContent = 'Select location first';
    } else {
      wardSelect.options[0].textContent = 'Select ward';
    }
  });

  function showMessage(message, type) {
    statusMessage.textContent = message;
    statusMessage.className = `status-message ${type}`;
    statusMessage.hidden = false;
  }

  function validateFiles() {
    const allowed = ['application/pdf', 'image/jpeg', 'image/png'];
    for (const id of ['nationalId', 'votersCard']) {
      const input = document.getElementById(id);
      const file = input.files[0];
      if (id === 'nationalId' && !file) return 'Please attach the applicant’s National ID. This document is mandatory.';
      if (file && !allowed.includes(file.type)) return `${id === 'nationalId' ? 'National ID' : 'Voters card'} must be a PDF, JPG or PNG file.`;
      if (file && file.size > 5 * 1024 * 1024) return 'Each uploaded document must be 5 MB or smaller.';
    }
    return '';
  }

  function collectApplication() {
    const value = id => document.getElementById(id).value.trim();
    return {
      fullName: value('fullName'), email: value('email'), phone: value('phone'), date: value('date'),
      location: value('location'), ward: value('ward'), institution: value('nameofinstitution'),
      admissionNumber: value('AdmissionNumber')
    };
  }

  form.addEventListener('submit', async event => {
    event.preventDefault();
    statusMessage.hidden = true;
    downloadPanel.hidden = true;
    if (!form.reportValidity()) return;
    const fileError = validateFiles();
    if (fileError) { showMessage(fileError, 'error'); return; }

    submitBtn.disabled = true;
    submitBtn.querySelector('span').textContent = 'Submitting…';
    try {
      const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'The application could not be submitted. Please try again.');
      submittedData = collectApplication();
      submittedData.reference = result.reference;
      showMessage(`Application submitted successfully. Your reference number is ${result.reference}.`, 'success');
      downloadPanel.hidden = false;
      downloadPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } catch (error) {
      showMessage(error.message || 'A network error occurred. Please try again.', 'error');
    } finally {
      submitBtn.disabled = false;
      submitBtn.querySelector('span').textContent = 'Submit application';
    }
  });

  downloadBtn.addEventListener('click', () => {
    if (!submittedData) return;
    if (!window.jspdf || !window.jspdf.jsPDF) {
      showMessage('The PDF service could not load. Check your internet connection and try again.', 'error');
      return;
    }
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    const pageWidth = doc.internal.pageSize.getWidth();
    doc.setFillColor(20, 43, 74); doc.rect(0, 0, pageWidth, 38, 'F');
    doc.setTextColor(255, 255, 255); doc.setFont('helvetica', 'bold'); doc.setFontSize(17);
    doc.text('MUKURE WARD', 18, 16); doc.setFontSize(12); doc.text('BURSARY APPLICATION - APPLICANT COPY', 18, 27);
    doc.setTextColor(35, 52, 73); doc.setFont('helvetica', 'normal'); doc.setFontSize(11);
    const rows = [
      ['Application reference', submittedData.reference], ['Full name', submittedData.fullName], ['Email address', submittedData.email],
      ['Phone number', submittedData.phone], ['Application date', submittedData.date], ['Location', submittedData.location],
      ['Ward', submittedData.ward], ['Institution', submittedData.institution], ['Admission number', submittedData.admissionNumber]
    ];
    let y = 53;
    rows.forEach(([label, value]) => {
      doc.setFont('helvetica', 'bold'); doc.text(`${label}:`, 18, y);
      doc.setFont('helvetica', 'normal');
      const lines = doc.splitTextToSize(String(value || '-'), 105);
      doc.text(lines, 72, y);
      y += Math.max(10, lines.length * 6 + 3);
    });
    doc.setDrawColor(197, 164, 94); doc.line(18, y + 5, pageWidth - 18, y + 5);
    doc.setFontSize(9); doc.setTextColor(110, 122, 136);
    doc.text('This is a copy of the information submitted by the applicant.', 18, y + 14);
    doc.text('Keep this document for your records. Supporting documents are not embedded in this PDF.', 18, y + 21);
    doc.save(`Mukure_Bursary_Application_${submittedData.reference}.pdf`);
  });
});
