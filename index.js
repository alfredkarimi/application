document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('bursaryForm');
  const locationSelect = document.getElementById('location');
  const wardSelect = document.getElementById('ward');
  const submitBtn = document.getElementById('submitBtn');
  const statusMessage = document.getElementById('statusMessage');
  const downloadPanel = document.getElementById('downloadPanel');
  const downloadBtn = document.getElementById('downloadBtn');
  const downloadCopyBtn = document.getElementById('downloadCopyBtn');
  let submittedData = null;

  const today = new Date();
  const localToday = new Date(today.getTime() - today.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  const dateInput = document.getElementById('date');
  dateInput.value = localToday;
  dateInput.max = localToday;

  locationSelect.addEventListener('change', () => {
    wardSelect.disabled = !locationSelect.value;
    wardSelect.value = '';
    wardSelect.options[0].textContent = locationSelect.value ? 'Select ward' : 'Select location first';
  });

  function showMessage(message, type) {
    statusMessage.textContent = message;
    statusMessage.className = `status-message ${type}`;
    statusMessage.hidden = false;
  }

  function setSubmitting(isSubmitting) {
    submitBtn.disabled = isSubmitting;
    submitBtn.querySelector('.btn-text').textContent = isSubmitting ? 'Submitting application…' : 'Submit application';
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

  function generateApplicationPdf(data, options = {}) {
    if (!window.jspdf || !window.jspdf.jsPDF) {
      showMessage('The PDF service could not load. Check your internet connection and try again.', 'error');
      return;
    }
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    const pageWidth = doc.internal.pageSize.getWidth();
    const isDraft = !data.reference;
    doc.setFillColor(22, 58, 92); doc.rect(0, 0, pageWidth, 38, 'F');
    doc.setFillColor(216, 168, 90); doc.rect(0, 38, pageWidth, 2, 'F');
    doc.setTextColor(255, 255, 255); doc.setFont('helvetica', 'bold'); doc.setFontSize(17);
    doc.text('MUKURE WARD', 18, 16); doc.setFontSize(11); doc.setFont('helvetica', 'normal');
    doc.text(isDraft ? 'Bursary Application — Applicant Copy (Draft)' : 'Bursary Application — Applicant Copy', 18, 27);
    doc.setTextColor(31, 50, 71); doc.setFontSize(11);
    const rows = [
      ['Application reference', data.reference || 'Not submitted yet (draft copy)'],
      ['Full name', data.fullName], ['Email address', data.email], ['Phone number', data.phone],
      ['Application date', data.date], ['Location', data.location], ['Ward', data.ward],
      ['Institution', data.institution], ['Admission number', data.admissionNumber]
    ];
    let y = 56;
    rows.forEach(([label, value]) => {
      doc.setFont('helvetica', 'bold'); doc.setTextColor(70, 90, 112); doc.text(`${label}:`, 18, y);
      doc.setFont('helvetica', 'normal'); doc.setTextColor(31, 50, 71);
      const lines = doc.splitTextToSize(String(value || '-'), 105);
      doc.text(lines, 72, y);
      y += Math.max(10, lines.length * 6 + 3);
    });
    doc.setDrawColor(216, 168, 90); doc.line(18, y + 5, pageWidth - 18, y + 5);
    doc.setFontSize(9); doc.setTextColor(110, 122, 136);
    doc.text(isDraft ? 'This is a draft copy of the details entered by the applicant. It is not proof of submission.' : 'This is a copy of the information submitted by the applicant.', 18, y + 14);
    doc.text('Keep this document for your records. Supporting documents are not embedded in this PDF.', 18, y + 21);
    const name = (data.reference || data.fullName || 'draft').replace(/[^a-z0-9]+/gi, '_').replace(/^_+|_+$/g, '').slice(0, 40) || 'draft';
    doc.save(`Mukure_Bursary_Application_${name}.pdf`);
    if (options.successMessage) showMessage(options.successMessage, 'success');
  }

  downloadCopyBtn.addEventListener('click', () => {
    if (!form.reportValidity()) return;
    const data = collectApplication();
    generateApplicationPdf(data, { successMessage: 'A copy of your filled application details has been downloaded.' });
  });

  form.addEventListener('submit', async event => {
    event.preventDefault();
    statusMessage.hidden = true;
    downloadPanel.hidden = true;
    if (!form.reportValidity()) return;
    const fileError = validateFiles();
    if (fileError) { showMessage(fileError, 'error'); return; }

    setSubmitting(true);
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
      showMessage(error.message || 'A network error occurred. Please check your connection and try again.', 'error');
    } finally {
      setSubmitting(false);
    }
  });

  downloadBtn.addEventListener('click', () => {
    if (!submittedData) return;
    generateApplicationPdf(submittedData);
  });
});
