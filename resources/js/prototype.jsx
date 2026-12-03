import React, { useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { canClaim, canReschedule, canTransition, isSlotAvailable, minimumBookingDate } from './prototype-rules.js';

const KEY = 'cvsu-id-prototype-v2';
const today = () => new Date().toISOString().slice(0, 10);
const inDays = (n) => {
    const d = new Date();
    d.setDate(d.getDate() + n);
    return d.toISOString().slice(0, 10);
};

const seed = () => ({
    role: 'student',
    activeStudent: '2021-0001',
    settings: { minimumLeadDays: 2, dailyCapacity: 180, slotCapacity: 16, reviewCutoff: '12:00', rescheduleLimit: 2, rescheduleDeadlineDays: 1, photoPrompt: 'enhance this photo; lessen contrast; lessen saturation; retain facial structure; white background; color correction; lighting correction; change to white polo; change the size to 1x1' },
    slotBookings: { '2026-12-04': { '9:00 AM': 16 } },
    users: [
        { id: 1, name: 'Juan Miguel Santos', role: 'Student', account: '2021-0001', active: true },
        { id: 2, name: 'Ana Velasco', role: 'Staff', account: 'staff.ana', active: true },
        { id: 3, name: 'Liza Mendoza', role: 'Administrator', account: 'admin.liza', active: true },
    ],
    applications: [
        ['2021-0001','Juan Miguel Santos','BSIT','3rd Year','Draft'],
        ['2021-0002','Maria Clara Reyes','BSCS','2nd Year','Submitted'],
        ['2021-0003','Paolo De Leon','BSBA','4th Year','Under review'],
        ['2021-0004','Angela Mae Cruz','BSEE','1st Year','Approved'],
        ['2021-0005','Luis Gabriel Ramos','BSPSY','3rd Year','Returned for correction'],
        ['2021-0006','Nicole Anne Garcia','BSED','2nd Year','Rejected'],
        ['2021-0007','Carlos Miguel Torres','BSCE','4th Year','Claimed'],
        ['2021-0008','Jasmine Rose Villanueva','BSHM','3rd Year','Missed'],
    ].map(([studentNumber,name,program,year,status], i) => ({
        id: `APP-${String(i + 1).padStart(4, '0')}`, reference: `ID-2026-${String(i + 31).padStart(4, '0')}`,
        studentNumber, name, program, year, status,
        submittedAt: i ? `2026-12-0${(i % 3) + 1} 09:${20 + i}` : '',
        claimingDate: status === 'Missed' ? inDays(-1) : inDays(i % 4),
        claimingTime: ['7:00 AM','8:00 AM','9:00 AM','10:00 AM'][i % 4],
        remarks: status === 'Returned for correction' ? 'The photo background is not plain white.' : '',
        missedReason: status === 'Missed' ? 'No-show' : '',
        reschedules: status === 'Missed' ? 1 : 0, maxReschedules: 2,
        contact: '+63 9••• ••• •••', address: 'Brgy. •••, Indang, Cavite',
    })),
    audit: [
        { id: 1, user: 'Liza Mendoza', role: 'Administrator', action: 'Prototype initialized', record: 'System', oldValue: '', newValue: 'Seed data', time: '2026-12-03 08:00' },
    ],
    notifications: [
        { id: 1, title: 'Review reminder', body: 'Your ID application is in the review process.', read: false, time: '2026-12-03 08:15' },
    ],
});

function loadStore() {
    try {
        const raw = JSON.parse(localStorage.getItem(KEY));
        if (raw?.applications && raw?.settings && raw?.audit && raw?.users) return raw;
    } catch {}
    return seed();
}

function audit(store, item) {
    return { ...store, audit: [{ id: Date.now(), time: new Date().toLocaleString('en-PH', { hour12: false }), ...item }, ...store.audit] };
}

function Badge({ status }) {
    const classes = {
        Draft: 'bg-gray-100 text-gray-700', Submitted: 'bg-blue-50 text-blue-700',
        'Under review': 'bg-amber-50 text-amber-800', Approved: 'bg-emerald-50 text-emerald-700',
        'Returned for correction': 'bg-orange-50 text-orange-800', Rejected: 'bg-red-50 text-red-700',
        Claimed: 'bg-cvsu-green-50 text-cvsu-green', Missed: 'bg-slate-100 text-slate-700',
    };
    return <span className={`rounded-full px-2.5 py-1 text-xs font-bold ${classes[status] || classes.Draft}`}>{status}</span>;
}

function Card({ children, className = '' }) {
    return <section className={`rounded-2xl border border-gray-200 bg-white ${className}`}>{children}</section>;
}

function Header({ title, eyebrow, action }) {
    return <div className="mb-6 flex items-end justify-between gap-4"><div>{eyebrow && <p className="text-xs font-bold uppercase tracking-widest text-cvsu-gold">{eyebrow}</p>}<h1 className="mt-1 text-2xl font-semibold lg:text-3xl">{title}</h1></div>{action}</div>;
}

function App() {
    const [store, setStore] = useState(loadStore);
    const [view, setView] = useState(store.role === 'student' ? 'student.application' : store.role === 'staff' ? 'staff.queue' : 'admin.dashboard');
    const [toast, setToast] = useState('');
    const [privacy, setPrivacy] = useState(store.role === 'student');
    const [reviewId, setReviewId] = useState(null);

    useEffect(() => localStorage.setItem(KEY, JSON.stringify(store)), [store]);
    useEffect(() => {
        if (!toast) return;
        const id = setTimeout(() => setToast(''), 2800);
        return () => clearTimeout(id);
    }, [toast]);

    const notify = (message) => setToast(message);
    const mutate = (updater, message) => {
        setStore((current) => typeof updater === 'function' ? updater(current) : updater);
        if (message) notify(message);
    };
    const switchRole = (role) => {
        mutate((current) => audit({ ...current, role }, { user: role === 'student' ? 'Juan Miguel Santos' : role === 'staff' ? 'Ana Velasco' : 'Liza Mendoza', role: role[0].toUpperCase() + role.slice(1), action: 'Demo role switched', record: role, oldValue: current.role, newValue: role }), `Switched to ${role}`);
        setView(role === 'student' ? 'student.application' : role === 'staff' ? 'staff.queue' : 'admin.dashboard');
    };
    const reset = () => {
        const fresh = seed();
        localStorage.setItem(KEY, JSON.stringify(fresh));
        setStore(fresh);
        setView('student.application');
        notify('Demo data reset');
    };

    const allowedPrefix = store.role === 'student' ? 'student.' : store.role === 'staff' ? 'staff.' : 'admin.';
    return (
        <div className="min-h-screen bg-cvsu-bg text-cvsu-ink">
            {privacy && store.role === 'student' && <div className="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4"><div className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl"><h2 className="text-xl font-semibold">Data privacy notice</h2><p className="mt-3 text-sm leading-6 text-cvsu-muted">This fictional prototype collects and masks student information, photos, signatures, and claim schedules. Contact details stay masked unless Reveal is used.</p><button onClick={() => { mutate((current) => audit(current, { user: 'Juan Miguel Santos', role: 'Student', action: 'Privacy consent', record: '2021-0001', oldValue: 'Not confirmed', newValue: 'Confirmed' }), 'Privacy consent recorded'); setPrivacy(false); }} className="mt-6 min-h-11 w-full rounded-lg bg-cvsu-green font-semibold text-white">I understand and consent</button></div></div>}
            <header className="sticky top-0 z-30 border-b border-gray-200 bg-white">
                <div className="mx-auto flex h-16 max-w-[1500px] items-center justify-between px-4">
                    <button onClick={() => setView(store.role === 'student' ? 'student.application' : store.role === 'staff' ? 'staff.queue' : 'admin.dashboard')} className="flex items-center gap-3"><img src="/images/cvsu-logo.png" alt="" className="h-10 w-10 object-contain"/><span className="text-left"><b className="block text-sm">CvSU ID Portal</b><small className="text-cvsu-muted">Main Campus</small></span></button>
                    <div className="flex gap-2"><select aria-label="Demo role switcher" value={store.role} onChange={(e) => switchRole(e.target.value)} className="h-11 rounded-lg border border-gray-300 px-3 text-sm font-semibold"><option value="student">Student demo</option><option value="staff">Staff demo</option><option value="admin">Admin demo</option></select><button onClick={reset} className="hidden h-11 rounded-lg border border-gray-300 px-3 text-sm font-semibold sm:block">Reset demo</button></div>
                </div>
            </header>
            <div className="mx-auto flex max-w-[1500px]">
                <aside className="hidden w-64 shrink-0 border-r border-gray-200 bg-white lg:block"><nav className="space-y-1 p-4">{nav(store.role).map((item) => <button key={item.view} onClick={() => setView(item.view)} className={`min-h-11 w-full rounded-lg px-3 text-left text-sm font-semibold ${view === item.view ? 'bg-cvsu-green-50 text-cvsu-green' : 'text-slate-600'}`}>{item.label}</button>)}</nav></aside>
                <main className="min-w-0 flex-1 p-4 lg:p-7">
                    {view.startsWith(allowedPrefix) ? <Router view={view} store={store} mutate={mutate} notify={notify} setView={setView} reviewId={reviewId} setReviewId={setReviewId} /> : <Card className="grid min-h-[70vh] place-items-center p-8 text-center"><div><h1 className="text-2xl font-semibold">No access</h1><p className="mt-2 text-cvsu-muted">This page is restricted to another role.</p></div></Card>}
                </main>
            </div>
            {toast && <div role="status" className="fixed bottom-4 right-4 z-50 rounded-lg bg-cvsu-ink px-4 py-3 text-sm font-semibold text-white shadow-lg">{toast}</div>}
        </div>
    );
}

function nav(role) {
    if (role === 'staff') return [['Review queue','staff.queue'],['Claiming day','staff.claiming'],['Missed schedules','staff.missed'],['Today summary','staff.summary']].map(([label,view]) => ({ label, view }));
    if (role === 'admin') return [['Dashboard','admin.dashboard'],['Users & roles','admin.users'],['Settings','admin.settings'],['Import CSV','admin.import'],['Reports','admin.reports'],['Audit log','admin.audit']].map(([label,view]) => ({ label, view }));
    return [['My application','student.application'],['Status','student.status'],['Reschedule','student.schedule'],['Notifications','student.notifications']].map(([label,view]) => ({ label, view }));
}

function Router({ view, store, mutate, notify, setView, reviewId, setReviewId }) {
    if (view === 'student.application') return <StudentApplication store={store} mutate={mutate} notify={notify} setView={setView}/>;
    if (view === 'student.status') return <StudentStatus store={store} mutate={mutate} notify={notify} setView={setView}/>;
    if (view === 'student.schedule') return <StudentSchedule store={store} mutate={mutate} notify={notify} setView={setView}/>;
    if (view === 'student.notifications') return <Notifications store={store} mutate={mutate}/>;
    if (view === 'staff.queue') return <StaffQueue store={store} mutate={mutate} notify={notify} setView={setView} setReviewId={setReviewId}/>;
    if (view === 'staff.review') return <StaffReview store={store} mutate={mutate} notify={notify} setView={setView} reviewId={reviewId}/>;
    if (view === 'staff.claiming') return <StaffClaiming store={store} mutate={mutate} notify={notify}/>;
    if (view === 'staff.missed') return <Missed store={store} mutate={mutate} notify={notify}/>;
    if (view === 'staff.summary') return <Summary store={store}/>;
    if (view === 'admin.dashboard') return <AdminDashboard store={store} setView={setView}/>;
    if (view === 'admin.users') return <AdminUsers store={store} mutate={mutate}/>;
    if (view === 'admin.settings') return <AdminSettings store={store} mutate={mutate}/>;
    if (view === 'admin.import') return <AdminImport store={store} mutate={mutate}/>;
    if (view === 'admin.reports') return <AdminReports store={store}/>;
    if (view === 'admin.audit') return <AdminAudit store={store}/>;
    return null;
}

function StudentApplication({ store, mutate, notify, setView }) {
    const app = store.applications.find((item) => item.studentNumber === store.activeStudent);
    if (app.status !== 'Draft' && app.status !== 'Returned for correction') return <StudentStatus store={store} mutate={mutate} notify={notify} setView={setView}/>;
    const [step,setStep] = useState(app.status === 'Returned for correction' ? 1 : 0);
    const [confirmed,setConfirmed] = useState(false);
    const [photo,setPhoto] = useState(null);
    const [checks,setChecks] = useState(null);
    const [owned,setOwned] = useState(false);
    const [signed,setSigned] = useState(false);
    const [date,setDate] = useState(app.claimingDate);
    const [slot,setSlot] = useState(app.claimingTime);
    const [submitted,setSubmitted] = useState(false);
    const minimum = minimumBookingDate(new Date(), store.settings.minimumLeadDays);
    const slots = ['7:00 AM','8:00 AM','9:00 AM','10:00 AM','11:00 AM','12:00 PM','1:00 PM','2:00 PM','3:00 PM','4:00 PM','5:00 PM','6:00 PM'];

    const handlePhoto = (event) => {
        const file = event.target.files?.[0];
        if (!file) return;
        setPhoto(file);
        const reader = new FileReader();
        reader.onload = () => {
            const image = new Image();
            image.onload = () => setChecks({
                type: ['image/jpeg','image/png'].includes(file.type),
                size: file.size <= 5 * 1024 * 1024,
                pixels: image.width >= 600 && image.height >= 600,
                square: Math.abs(image.width - image.height) <= 2,
                face: !/fail|bad|no-face/i.test(file.name),
                background: !/bad|dark|busy/i.test(file.name),
            });
            image.src = reader.result;
        };
        reader.readAsDataURL(file);
    };
    const photoValid = checks && Object.values(checks).every(Boolean);
    const canNext = step === 0 ? confirmed : step === 1 ? photoValid && owned : step === 2 ? signed : !!date && !!slot;

    const submit = () => {
        if (date < minimum) { notify('Choose a date at least 2 days from today.'); return; }
        const count = store.slotBookings?.[date]?.[slot] || 0;
        if (!isSlotAvailable(count, store.settings.slotCapacity)) { notify('That slot just filled up. Choose another slot.'); return; }
        mutate((current) => {
            const updatedApps = current.applications.map((item) => item.studentNumber === current.activeStudent ? { ...item, status: 'Submitted', claimingDate: date, claimingTime: slot, submittedAt: new Date().toLocaleString('en-PH', { hour12: false }) } : item);
            const bookings = { ...current.slotBookings, [date]: { ...current.slotBookings?.[date], [slot]: count + 1 } };
            return audit({ ...current, applications: updatedApps, slotBookings: bookings }, { user: app.name, role: 'Student', action: 'Application submitted', record: app.id, oldValue: app.status, newValue: 'Submitted' });
        }, 'Application submitted');
        setSubmitted(true);
    };

    if (submitted) return <Card className="mx-auto max-w-xl p-8 text-center"><h1 className="text-2xl font-semibold">Claiming slip ready</h1><p className="mt-3 text-cvsu-muted">Reference</p><p className="mt-1 text-xl font-bold text-cvsu-green">{app.reference}</p><div className="mx-auto mt-6 grid h-40 w-40 grid-cols-5 gap-1 border-2 border-dashed border-gray-300 p-4">{Array.from({length:25},(_,i) => <span key={i} className={`h-5 w-5 ${i % 3 ? 'bg-cvsu-ink' : 'bg-white'}`}/>)}</div><p className="mt-5 font-semibold">{date} · {slot}</p><button onClick={() => setView('student.status')} className="mt-6 min-h-11 w-full rounded-lg bg-cvsu-green font-semibold text-white">View my application</button></Card>;

    return <div><Header eyebrow="Student" title={app.status === 'Returned for correction' ? 'Correct and resubmit' : 'Create ID application'} action={<span className="text-sm text-cvsu-muted">Step {step + 1} of 4</span>}/>
        {app.remarks && <Card className="mb-5 border-orange-200 bg-orange-50 p-4"><b>Review remarks:</b> {app.remarks}</Card>}
        <div className="mb-5 grid grid-cols-4 gap-2">{['Information','Photo','Signature','Schedule'].map((label,i) => <button key={label} onClick={() => i <= step && setStep(i)} className={`min-h-11 rounded-lg text-xs font-semibold ${i === step ? 'bg-cvsu-green text-white' : i < step ? 'bg-cvsu-green-50 text-cvsu-green' : 'bg-white text-slate-400'}`}>{i + 1}. {label}</button>)}</div>
        <Card className="p-5 lg:p-7">
            {step === 0 && <div className="grid gap-4 md:grid-cols-2">{[['Name',app.name],['Student number',app.studentNumber],['Program',app.program],['Year level',app.year]].map(([label,value]) => <label key={label}><b className="mb-2 block text-sm">{label}</b><input readOnly value={value} className="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3"/></label>)}<label className="md:col-span-2 flex gap-3"><input type="checkbox" checked={confirmed} onChange={(e) => setConfirmed(e.target.checked)} className="mt-1 h-5 w-5"/><span className="text-sm font-semibold">These details are correct</span></label></div>}
            {step === 1 && <div className="grid gap-5 lg:grid-cols-[1fr_260px]"><div><label className="text-sm font-semibold">Upload JPG or PNG photo</label><input type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" onChange={handlePhoto} className="mt-2 block w-full rounded-lg border border-dashed p-3"/>{checks && <div className="mt-4 grid grid-cols-2 gap-2">{[['JPG or PNG',checks.type],['5 MB maximum',checks.size],['600 × 600',checks.pixels],['Square 1:1',checks.square],['Face detected',checks.face],['White background',checks.background]].map(([label,pass]) => <div key={label} className={`rounded-lg p-2 text-sm ${pass ? 'bg-cvsu-green-50 text-cvsu-green' : 'bg-red-50 text-red-700'}`}>{pass ? '✓' : '!'} {label}</div>)}</div>}<label className="mt-4 flex gap-3"><input type="checkbox" checked={owned} onChange={(e) => setOwned(e.target.checked)} className="mt-1 h-5 w-5"/><span className="text-sm font-semibold">This is my own, recent photo.</span></label></div><Card className="h-fit p-4"><b className="text-xs uppercase text-cvsu-muted">Photo prompt</b><p className="mt-2 text-xs leading-5 text-cvsu-muted">{store.settings.photoPrompt}</p></Card></div>}
            {step === 2 && <div><p className="text-sm text-cvsu-muted">Draw or confirm your official signature.</p><canvas id="signature-pad" className="mt-4 h-44 w-full rounded-xl border border-dashed border-gray-300"/><label className="mt-4 flex gap-3"><input type="checkbox" checked={signed} onChange={(e) => setSigned(e.target.checked)} className="mt-1 h-5 w-5"/><span className="text-sm font-semibold">Signature is complete</span></label></div>}
            {step === 3 && <div className="grid gap-5 lg:grid-cols-[1fr_300px]"><div><label className="text-sm font-semibold">Claiming date</label><input type="date" min={minimum} value={date} onChange={(e) => setDate(e.target.value)} className="mt-2 h-11 w-full rounded-lg border border-gray-300 px-3"/><div className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">{slots.map((item) => { const full = !isSlotAvailable(store.slotBookings?.[date]?.[item] || 0, store.settings.slotCapacity); return <button key={item} disabled={full} onClick={() => setSlot(item)} className={`min-h-14 rounded-lg border text-xs font-semibold ${slot === item ? 'border-cvsu-green bg-cvsu-green-50 text-cvsu-green' : 'border-gray-300'} disabled:bg-gray-100 disabled:text-gray-400`}>{item}<small className="block">{full ? 'Full' : `${store.settings.slotCapacity - (store.slotBookings?.[date]?.[item] || 0)} left`}</small></button>; })}</div></div><Card className="h-fit p-5"><b>Summary</b><p className="mt-3">{date || 'Select date'}</p><p className="text-cvsu-muted">{slot || 'Select time'}</p></Card></div>}
            <div className="mt-6 flex justify-between border-t border-gray-100 pt-5"><button disabled={step === 0} onClick={() => setStep(step - 1)} className="min-h-11 rounded-lg border border-gray-300 px-5 font-semibold disabled:opacity-40">Back</button>{step < 3 ? <button disabled={!canNext} onClick={() => setStep(step + 1)} className="min-h-11 rounded-lg bg-cvsu-green px-5 font-semibold text-white disabled:opacity-40">Next</button> : <button disabled={!canNext} onClick={submit} className="min-h-11 rounded-lg bg-cvsu-green px-5 font-semibold text-white disabled:opacity-40">Submit application</button>}</div>
        </Card>
    </div>;
}
