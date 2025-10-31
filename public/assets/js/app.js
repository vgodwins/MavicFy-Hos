(() => {
  const { createApp } = Vue;

  createApp({
    data() {
      return {
        // Core navigation/state
        currentView: 'hospitals',
        currentModule: '',
        role: 'SuperAdmin',
        message: '',
        messageType: 'success',
        // Hospitals
        hospitals: [],
        selectedHospitalId: '',
        selectedHospital: null,
        showHospitalForm: false,
        editingHospital: null,
        hospitalForm: { name: '', code: '', phone: '', email: '', address: '' },
        // Patients
        patients: [],
        showPatientForm: false,
        editingPatient: null,
        patientForm: { first_name: '', last_name: '', dob: '', sex: '', phone: '', email: '', address: '' },
        // Dynamic module
        moduleItems: [],
        showModuleForm: false,
        editingModuleItem: null,
        moduleForm: {},
        // CSV import state
        moduleCsvFile: null,
        patientsCsvFile: null,
        // Referrals state
        showReferralForm: false,
        referralPatient: null,
        referralForm: { department_id: '', reason: '', report: '' },
        departmentsCache: [],
        // POS state
        posScan: '',
        posSearch: '',
        posMedicines: [],
        posResults: [],
        posCart: [],
        posPayment: { method: 'Cash', reference: '', notes: '', customer_name: '' }
      };
    },
    created() {
      this.loadHospitals();
    },
    methods: {
      // Notifications
      notify(msg, type='success') {
        this.message = msg;
        this.messageType = type;
        setTimeout(() => { this.message = ''; }, 3000);
      },
      onRoleChange() { this.notify(`Role set to ${this.role}`, 'success'); },
      // Navigation
      switchView(view) {
        this.currentView = view;
        if (view === 'patients' && this.selectedHospitalId) this.loadPatients();
      },
      openPos() {
        this.currentView = 'pos';
        if (!this.selectedHospitalId && this.hospitals.length) {
          this.selectedHospitalId = this.hospitals[0].id;
          this.selectedHospital = this.hospitals[0];
        }
        this.loadPosMedicines();
      },
      switchModule(key) {
        this.currentModule = key;
        this.currentView = 'module';
        if (!this.modules[key].global) {
          if (!this.selectedHospitalId && this.hospitals.length) {
            this.selectedHospitalId = this.hospitals[0].id;
            this.selectedHospital = this.hospitals[0];
          }
        }
        this.resetModuleForm();
        this.loadModuleItems();
      },
      // Hospitals
      async loadHospitals() {
        try {
          this.hospitals = await api.getHospitals();
          if (this.selectedHospitalId) {
            const found = this.hospitals.find(h => h.id === this.selectedHospitalId);
            this.selectedHospital = found || null;
          }
        } catch (e) { this.notify(e.message, 'error'); }
      },
      selectHospital(h) {
        this.selectedHospitalId = h.id;
        this.selectedHospital = h;
        this.currentView = 'patients';
        this.loadPatients();
      },
      editHospital(h) {
        this.editingHospital = h;
        this.hospitalForm = { name: h.name || '', code: h.code || '', phone: h.phone || '', email: h.email || '', address: h.address || '' };
        this.showHospitalForm = true;
      },
      cancelHospital() {
        this.showHospitalForm = false;
        this.editingHospital = null;
        this.hospitalForm = { name: '', code: '', phone: '', email: '', address: '' };
      },
      async saveHospital() {
        try {
          if (this.editingHospital) {
            await api.updateHospital(this.editingHospital.id, this.hospitalForm, this.role);
            this.notify('Hospital updated', 'success');
          } else {
            await api.createHospital(this.hospitalForm, this.role);
            this.notify('Hospital created', 'success');
          }
          this.cancelHospital();
          await this.loadHospitals();
        } catch (e) { this.notify(e.message, 'error'); }
      },
      onHospitalChange() {
        const found = this.hospitals.find(h => h.id === this.selectedHospitalId);
        this.selectedHospital = found || null;
        this.loadPatients();
      },
      onHospitalChangeModule() {
        const found = this.hospitals.find(h => h.id === this.selectedHospitalId);
        this.selectedHospital = found || null;
        this.loadModuleItems();
      },
      // Patients
      async loadPatients() {
        if (!this.selectedHospitalId) { this.patients = []; return; }
        try { this.patients = await api.getPatients(this.selectedHospitalId); }
        catch (e) { this.notify(e.message, 'error'); }
      },
      editPatient(p) {
        this.editingPatient = p;
        this.patientForm = { first_name: p.first_name || '', last_name: p.last_name || '', dob: p.dob || '', sex: p.sex || '', phone: p.phone || '', email: p.email || '', address: p.address || '' };
        this.showPatientForm = true;
      },
      cancelPatient() {
        this.showPatientForm = false;
        this.editingPatient = null;
        this.patientForm = { first_name: '', last_name: '', dob: '', sex: '', phone: '', email: '', address: '' };
      },
      async savePatient() {
        if (!this.selectedHospitalId) return;
        try {
          if (this.editingPatient) {
            await api.updatePatient(this.selectedHospitalId, this.editingPatient.id, this.patientForm, this.role);
            this.notify('Patient updated', 'success');
          } else {
            await api.createPatient(this.selectedHospitalId, this.patientForm, this.role);
            this.notify('Patient created', 'success');
          }
          this.cancelPatient();
          await this.loadPatients();
        } catch (e) { this.notify(e.message, 'error'); }
      },
      // Dynamic modules
      async loadModuleItems() {
        if (!this.currentModule) return;
        const m = this.modules[this.currentModule];
        try { this.moduleItems = await api.resourceList(this.selectedHospitalId, m.path, !!m.global); }
        catch (e) { this.notify(e.message, 'error'); }
      },
      resetModuleForm() {
        const m = this.modules[this.currentModule];
        this.moduleForm = {};
        (m.fields || []).forEach(f => this.moduleForm[f] = '');
        this.showModuleForm = false;
        this.editingModuleItem = null;
      },
      newModuleItem() { this.resetModuleForm(); this.showModuleForm = true; },
      editModuleItem(item) {
        this.editingModuleItem = item;
        const m = this.modules[this.currentModule];
        const form = {};
        (m.fields || []).forEach(f => form[f] = item[f] ?? '');
        this.moduleForm = form;
        this.showModuleForm = true;
      },
      cancelModuleItem() { this.resetModuleForm(); },
      async saveModuleItem() {
        const m = this.modules[this.currentModule];
        try {
          if (this.editingModuleItem) {
            await api.resourceUpdate(this.selectedHospitalId, m.path, this.editingModuleItem.id, this.moduleForm, this.role, !!m.global);
            this.notify(`${m.label} updated`, 'success');
          } else {
            await api.resourceCreate(this.selectedHospitalId, m.path, this.moduleForm, this.role, !!m.global);
            this.notify(`${m.label} created`, 'success');
          }
          this.cancelModuleItem();
          await this.loadModuleItems();
        } catch (e) { this.notify(e.message, 'error'); }
      },
      // CSV import helpers
      onModuleCsvFile(e) { this.moduleCsvFile = e.target.files && e.target.files[0] ? e.target.files[0] : null; },
      async importModuleCsv() {
        if (!this.moduleCsvFile) return;
        const m = this.modules[this.currentModule];
        try {
          const text = await this.moduleCsvFile.text();
          const rows = this.parseCSV(text);
          let created = 0;
          for (const row of rows) {
            const payload = {};
            (m.fields || []).forEach(f => payload[f] = row[f] ?? '');
            await api.resourceCreate(this.selectedHospitalId, m.path, payload, this.role, !!m.global);
            created++;
          }
          this.notify(`Imported ${created} ${m.label} from CSV`, 'success');
          await this.loadModuleItems();
        } catch (e) { this.notify(`CSV import failed: ${e.message}`, 'error'); }
      },
      onPatientsCsvFile(e) { this.patientsCsvFile = e.target.files && e.target.files[0] ? e.target.files[0] : null; },
      async importPatientsCsv() {
        if (!this.patientsCsvFile || !this.selectedHospitalId) return;
        try {
          const text = await this.patientsCsvFile.text();
          const rows = this.parseCSV(text);
          let created = 0;
          for (const row of rows) {
            const payload = {
              first_name: row.first_name || row.first || row.firstname || '',
              last_name: row.last_name || row.last || row.lastname || '',
              dob: row.dob || row.birthdate || row.date_of_birth || '',
              sex: row.sex || row.gender || '',
              phone: row.phone || row.mobile || '',
              email: row.email || '',
              address: row.address || ''
            };
            await api.createPatient(this.selectedHospitalId, payload, this.role);
            created++;
          }
          this.notify(`Imported ${created} patients from CSV`, 'success');
          await this.loadPatients();
        } catch (e) { this.notify(`CSV import failed: ${e.message}`, 'error'); }
      },
      parseCSV(text) {
        const lines = text.split(/\r?\n/).filter(l => l.trim().length > 0);
        if (lines.length === 0) return [];
        const headers = lines[0].split(',').map(h => h.trim());
        const rows = [];
        for (let i = 1; i < lines.length; i++) {
          const cols = lines[i].split(',');
          const obj = {};
          headers.forEach((h, idx) => { obj[h] = (cols[idx] || '').trim(); });
          rows.push(obj);
        }
        return rows;
      },
      // POS methods
      async loadPosMedicines() {
        if (!this.selectedHospitalId) { this.posMedicines = []; this.posResults = []; return; }
        try {
          const meds = await api.resourceList(this.selectedHospitalId, 'medicines');
          this.posMedicines = Array.isArray(meds) ? meds : [];
          this.onPosSearch();
        } catch (e) { this.notify(e.message, 'error'); }
      },
      onPosScanEnter() {
        const code = (this.posScan || '').trim();
        if (!code) return;
        const med = this.posMedicines.find(m => (m.barcode || '') === code);
        if (med) this.addToCartFromMed(med);
        else this.notify('No medicine with that barcode', 'error');
        this.posScan = '';
      },
      onPosSearch() {
        const q = (this.posSearch || '').toLowerCase();
        this.posResults = !q ? this.posMedicines.slice(0, 20) : this.posMedicines.filter(m => (m.name || '').toLowerCase().includes(q)).slice(0, 50);
      },
      addToCartFromMed(med) {
        const price = parseFloat(med.price || 0) || 0;
        const barcode = med.barcode || '';
        const existing = this.posCart.find(i => i.barcode === barcode);
        if (existing) { existing.quantity += 1; return; }
        this.posCart.push({ barcode, name: med.name || 'Item', price, quantity: 1 });
      },
      incCartItem(item) { item.quantity += 1; },
      decCartItem(item) { item.quantity = Math.max(0, item.quantity - 1); if (item.quantity === 0) this.removeCartItem(item); },
      removeCartItem(item) { this.posCart = this.posCart.filter(i => i !== item); },
      cartTotal() { return this.posCart.reduce((s, i) => s + (i.price * i.quantity), 0); },
      async posCheckout() {
        if (!this.selectedHospitalId) { this.notify('Select hospital', 'error'); return; }
        if (!this.posCart.length) { this.notify('Cart is empty', 'error'); return; }
        const payload = {
          items: this.posCart.map(i => ({ barcode: i.barcode, name: i.name, price: i.price, quantity: i.quantity })),
          method: this.posPayment.method,
          reference: this.posPayment.reference,
          notes: this.posPayment.notes,
          customer_name: this.posPayment.customer_name
        };
        try {
          const sale = await api.posCheckout(this.selectedHospitalId, payload, this.role);
          this.printPosReceipt(sale);
          this.posCart = [];
          this.posPayment = { method: 'Cash', reference: '', notes: '', customer_name: '' };
          this.notify('Sale recorded', 'success');
        } catch (e) { this.notify(e.message || 'Checkout failed', 'error'); }
      },
      printPosReceipt(sale) {
        const win = window.open('', '_blank');
        const hospitalName = this.selectedHospital ? (this.selectedHospital.name || 'Hospital') : 'Hospital';
        const now = new Date(sale.created_at || Date.now());
        const lines = [];
        lines.push(`<div class=\"center\"><strong>${hospitalName}</strong><br/>PHARMACY POS</div>`);
        lines.push('<div class=\"line\"></div>');
        (sale.items || []).forEach(i => {
          const qty = i.quantity || 0;
          const price = Number(i.price || 0).toFixed(2);
          const total = Number(i.line_total || (qty * (i.price || 0))).toFixed(2);
          lines.push(`<div class=\"kv\"><span>${i.name} x${qty} @ ${price}</span><span>${total}</span></div>`);
        });
        lines.push('<div class=\"line\"></div>');
        lines.push(`<div class=\"kv\"><span>Total</span><span>${Number(sale.total || 0).toFixed(2)}</span></div>`);
        lines.push(`<div class=\"kv\"><span>Method</span><span>${sale.method || 'Cash'}</span></div>`);
        if (sale.customer_name) lines.push(`<div>Customer: ${sale.customer_name}</div>`);
        if (sale.reference) lines.push(`<div>Ref: ${sale.reference}</div>`);
        lines.push(`<div>Date: ${now.toLocaleString()}</div>`);
        const receipt = `
<html><head><title>POS Receipt</title>
<style>
  @media print { @page { size: 80mm auto; margin: 5mm; } }
  body { font-family: monospace; width: 300px; }
  .center { text-align: center; }
  .line { border-top: 1px dashed #000; margin: 6px 0; }
  .kv { display: flex; justify-content: space-between; }
</style>
</head><body>
${lines.join('\n')}
<div class=\"line\"></div>
<div class=\"center\">Thank you</div>
</body></html>`;
        win.document.write(receipt);
        win.document.close();
        win.focus();
        win.print();
        win.close();
      },
      // POS-style receipt printing for payments
      printPaymentReceipt(item) {
        const win = window.open('', '_blank');
        const hospitalName = this.selectedHospital ? (this.selectedHospital.name || 'Hospital') : 'Hospital';
        const now = new Date();
        const receipt = `
<html><head><title>Receipt</title>
<style>
  @media print { @page { size: 80mm auto; margin: 5mm; } }
  body { font-family: monospace; width: 300px; }
  .center { text-align: center; }
  .line { border-top: 1px dashed #000; margin: 6px 0; }
  .kv { display: flex; justify-content: space-between; }
</style>
</head><body>
<div class="center"><strong>${hospitalName}</strong><br/>POS RECEIPT</div>
<div class="line"></div>
<div>Date: ${now.toLocaleString()}</div>
<div class="kv"><span>Method</span><span>${item.method || '-'}</span></div>
<div class="kv"><span>Amount</span><span>${item.amount || '-'}</span></div>
<div class="kv"><span>Reference</span><span>${item.reference || '-'}</span></div>
<div class="line"></div>
<div class="center">Thank you</div>
</body></html>`;
        win.document.write(receipt);
        win.document.close();
        win.focus();
        win.print();
        win.close();
      },
      // Referral workflow
      async loadDepartments() {
        try { this.departmentsCache = await api.resourceList(this.selectedHospitalId, 'departments'); }
        catch (e) { this.notify(e.message, 'error'); }
      },
      openReferralForm(p) {
        this.referralPatient = p;
        this.referralForm = { department_id: '', reason: '', report: '' };
        this.showReferralForm = true;
        this.loadDepartments();
      },
      cancelReferral() {
        this.showReferralForm = false;
        this.referralPatient = null;
        this.referralForm = { department_id: '', reason: '', report: '' };
      },
      async saveReferral() {
        if (!this.selectedHospitalId || !this.referralPatient || !this.referralForm.department_id) return;
        const payload = {
          patient_id: this.referralPatient.id,
          department_id: this.referralForm.department_id,
          reason: this.referralForm.reason,
          report: this.referralForm.report,
          status: 'Pending'
        };
        try {
          await api.resourceCreate(this.selectedHospitalId, 'referrals', payload, this.role);
          this.notify('Referral created', 'success');
          this.cancelReferral();
        } catch (e) { this.notify(e.message, 'error'); }
      }
    },
    computed: {
      modules() {
        return {
          appointments: { label: 'Appointments', path: 'appointments', fields: ['title','date','status','notes'], writeRoles: ['Receptionist','Doctor','HospitalAdmin'] },
          invoices: { label: 'Invoices', path: 'invoices', fields: ['number','amount','status','notes'], writeRoles: ['Accountant','HospitalAdmin','SuperAdmin'] },
          payments: { label: 'Payments', path: 'payments', fields: ['method','amount','reference','notes'], writeRoles: ['Cashier','Accountant','HospitalAdmin'] },
          staff: { label: 'Staff', path: 'staff', fields: ['first_name','last_name','role','phone','email'], writeRoles: ['HospitalAdmin'], csvImport: true },
          inventory: { label: 'Inventory', path: 'inventory', fields: ['name','sku','quantity','unit','min_level'], writeRoles: ['InventoryManager','HospitalAdmin'], csvImport: true },
          vendors: { label: 'Vendors', path: 'vendors', fields: ['name','contact','phone','email'], writeRoles: ['InventoryManager','HospitalAdmin'] },
          purchases: { label: 'Purchases', path: 'purchases', fields: ['order_no','vendor','amount','status'], writeRoles: ['InventoryManager','HospitalAdmin','Accountant'] },
          medicines: { label: 'Medicines', path: 'medicines', fields: ['name','form','strength','barcode','price'], writeRoles: ['Pharmacist','HospitalAdmin'] },
          prescriptions: { label: 'Prescriptions', path: 'prescriptions', fields: ['patient_id','doctor','items','notes'], writeRoles: ['Doctor','HospitalAdmin'] },
          lab_tests: { label: 'Lab Tests', path: 'lab-tests', fields: ['test_name','patient_id','status','result'], writeRoles: ['LabTechnician','Doctor','HospitalAdmin'] },
          radiology: { label: 'Radiology', path: 'radiology', fields: ['study','patient_id','status','result'], writeRoles: ['RadiologyTechnician','Doctor','HospitalAdmin'] },
          wards: { label: 'Wards', path: 'wards', fields: ['name','floor','capacity'], writeRoles: ['HospitalAdmin'] },
          beds: { label: 'Beds', path: 'beds', fields: ['ward_id','number','status'], writeRoles: ['HospitalAdmin'] },
          documents: { label: 'Documents', path: 'documents', fields: ['title','type','url','notes'], writeRoles: ['HospitalAdmin'] },
          notifications: { label: 'Notifications', path: 'notifications', fields: ['title','message','audience','status'], writeRoles: ['HospitalAdmin','SuperAdmin'] },
          settings: { label: 'Settings', path: 'settings', fields: ['key','value','description'], writeRoles: ['HospitalAdmin','SuperAdmin'], global: true },
          // Finance modules
          accounts: { label: 'Accounts', path: 'accounts', fields: ['name','number','type','description'], writeRoles: ['Accountant','HospitalAdmin','SuperAdmin'] },
          incomes: { label: 'Income', path: 'incomes', fields: ['date','source','amount','account','notes','ref'], writeRoles: ['Accountant','HospitalAdmin','SuperAdmin'] },
          expenditures: { label: 'Expenditures', path: 'expenditures', fields: ['date','category','amount','account','notes','ref'], writeRoles: ['Accountant','HospitalAdmin','SuperAdmin'] },
          salaries: { label: 'Salaries', path: 'salaries', fields: ['date','staff_id','amount','status','notes'], writeRoles: ['Accountant','HospitalAdmin','SuperAdmin'] },
          // Admin/Clinical additions
          departments: { label: 'Departments', path: 'departments', fields: ['name','code','description'], writeRoles: ['HospitalAdmin'] },
          referrals: { label: 'Referrals', path: 'referrals', fields: ['patient_id','department_id','reason','status','report','result_link'], writeRoles: ['Doctor','HospitalAdmin'] }
        };
      }
    }
  }).mount('#app');
})();
