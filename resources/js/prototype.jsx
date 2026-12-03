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
            {step === 2 && <div><SignaturePad onCapture={() => setSigned(true)} label="Draw your official signature"/><label className="mt-4 flex gap-3"><input type="checkbox" checked={signed} onChange={(e) => setSigned(e.target.checked)} className="mt-1 h-5 w-5"/><span className="text-sm font-semibold">Signature is complete</span></label></div>}
            {step === 3 && <div className="grid gap-5 lg:grid-cols-[1fr_300px]"><div><label className="text-sm font-semibold">Claiming date</label><input type="date" min={minimum} value={date} onChange={(e) => setDate(e.target.value)} className="mt-2 h-11 w-full rounded-lg border border-gray-300 px-3"/><div className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">{slots.map((item) => { const full = !isSlotAvailable(store.slotBookings?.[date]?.[item] || 0, store.settings.slotCapacity); return <button key={item} disabled={full} onClick={() => setSlot(item)} className={`min-h-14 rounded-lg border text-xs font-semibold ${slot === item ? 'border-cvsu-green bg-cvsu-green-50 text-cvsu-green' : 'border-gray-300'} disabled:bg-gray-100 disabled:text-gray-400`}>{item}<small className="block">{full ? 'Full' : `${store.settings.slotCapacity - (store.slotBookings?.[date]?.[item] || 0)} left`}</small></button>; })}</div></div><Card className="h-fit p-5"><b>Summary</b><p className="mt-3">{date || 'Select date'}</p><p className="text-cvsu-muted">{slot || 'Select time'}</p></Card></div>}
            <div className="mt-6 flex justify-between border-t border-gray-100 pt-5"><button disabled={step === 0} onClick={() => setStep(step - 1)} className="min-h-11 rounded-lg border border-gray-300 px-5 font-semibold disabled:opacity-40">Back</button>{step < 3 ? <button disabled={!canNext} onClick={() => setStep(step + 1)} className="min-h-11 rounded-lg bg-cvsu-green px-5 font-semibold text-white disabled:opacity-40">Next</button> : <button disabled={!canNext} onClick={submit} className="min-h-11 rounded-lg bg-cvsu-green px-5 font-semibold text-white disabled:opacity-40">Submit application</button>}</div>
        </Card>
    </div>;
}

function SignaturePad({ onCapture, label = 'Draw signature' }) {
    const canvasRef = useRef(null);
    const drawing = useRef(false);
    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) return;
        const ratio = window.devicePixelRatio || 1;
        canvas.width = canvas.clientWidth * ratio;
        canvas.height = 180 * ratio;
        const context = canvas.getContext('2d');
        context.scale(ratio, ratio);
        context.lineWidth = 2;
        context.lineCap = 'round';
    }, []);
    const point = (event) => {
        const rect = canvasRef.current.getBoundingClientRect();
        return { x: event.clientX - rect.left, y: event.clientY - rect.top };
    };
    const start = (event) => {
        drawing.current = true;
        const context = canvasRef.current.getContext('2d');
        const p = point(event);
        context.beginPath();
        context.moveTo(p.x, p.y);
    };
    const move = (event) => {
        if (!drawing.current) return;
        const context = canvasRef.current.getContext('2d');
        const p = point(event);
        context.lineTo(p.x, p.y);
        context.stroke();
    };
    const clear = () => {
        const canvas = canvasRef.current;
        canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
    };
    return <div><p className="text-sm font-semibold">{label}</p><canvas ref={canvasRef} onPointerDown={start} onPointerMove={move} onPointerUp={() => { drawing.current = false; onCapture?.(); }} onPointerLeave={() => { drawing.current = false; }} className="mt-2 h-[180px] w-full touch-none rounded-xl border border-dashed border-gray-300 bg-white"/><button type="button" onClick={clear} className="mt-3 min-h-11 rounded-lg border border-gray-300 px-4 text-sm font-semibold">Clear and redo</button></div>;
}

function StudentStatus({ store, setView, mutate, notify }) {
    const app = store.applications.find((item) => item.studentNumber === store.activeStudent);
    const [revealed, setRevealed] = useState(false);
    return <div><Header eyebrow="Student" title="Application status" action={<Badge status={app.status}/>}/>
        {app.status === 'Returned for correction' && <Card className="mb-5 border-orange-200 bg-orange-50 p-4"><b>Correction required:</b> {app.remarks}</Card>}
        {app.status === 'Missed' && <Card className="mb-5 p-4"><b>Missed: {app.missedReason}</b><p className="mt-1 text-sm text-cvsu-muted">{app.maxReschedules - app.reschedules} reschedule(s) remaining</p></Card>}
        <div className="grid gap-5 lg:grid-cols-[1fr_320px]"><Card className="p-5"><p className="text-xs font-bold uppercase tracking-wide text-cvsu-muted">Status timeline</p>{['Submitted','Under review','Approved','Claimed'].map((status,i) => <div key={status} className="mt-4 flex gap-3"><span className={`mt-1 h-3 w-3 rounded-full ${i === 0 ? 'bg-cvsu-green' : 'bg-slate-300'}`}/><div><b>{status}</b><p className="text-sm text-cvsu-muted">{status === 'Submitted' ? app.submittedAt || 'Not submitted' : 'Status milestone'}</p></div></div>)}</Card>
        <Card className="h-fit p-5"><p className="text-xs font-bold uppercase text-cvsu-muted">Actions</p><div className="mt-3 space-y-3">{app.status === 'Returned for correction' && <button onClick={() => setView('student.application')} className="min-h-11 w-full rounded-lg bg-cvsu-green text-sm font-semibold text-white">Correct and resubmit</button>}{app.status === 'Missed' && app.reschedules < app.maxReschedules && <button onClick={() => setView('student.schedule')} className="min-h-11 w-full rounded-lg bg-cvsu-green text-sm font-semibold text-white">Reschedule</button>}{app.status === 'Rejected' && <button onClick={() => mutate((current) => audit({ ...current, applications: current.applications.map((item) => item.id === app.id ? { ...item, status: 'Draft', remarks: '' } : item) }, { user: app.name, role: 'Student', action: 'New application started', record: app.id, oldValue: 'Rejected', newValue: 'Draft' }), 'New application started')} className="min-h-11 w-full rounded-lg bg-cvsu-green text-sm font-semibold text-white">Start a new application</button>}</div><div className="mt-5 border-t border-gray-100 pt-4"><p className="text-xs font-bold uppercase text-cvsu-muted">Contact details</p><p className="mt-2 text-sm">{revealed ? '0912 345 6789 · Poblacion 1, Indang, Cavite' : app.contact + ' · ' + app.address}</p><button onClick={() => { setRevealed(!revealed); mutate((current) => audit(current, { user: app.name, role: 'Student', action: revealed ? 'Contact details masked' : 'Contact details revealed', record: app.id, oldValue: revealed ? 'Revealed' : 'Masked', newValue: revealed ? 'Masked' : 'Revealed' }), revealed ? 'Contact details masked' : 'Reveal logged'); }} className="mt-3 min-h-11 rounded-lg border border-gray-300 px-3 text-xs font-semibold">{revealed ? 'Hide' : 'Reveal'}</button></div></Card></div>
    </div>;
}

function StudentSchedule({ store, mutate, notify, setView }) {
    const app = store.applications.find((item) => item.studentNumber === store.activeStudent);
    const [date,setDate] = useState(app.claimingDate);
    const [slot,setSlot] = useState(app.claimingTime);
    const minimum = minimumBookingDate(new Date(), store.settings.minimumLeadDays);
    const slots = ['7:00 AM','8:00 AM','9:00 AM','10:00 AM','11:00 AM','12:00 PM','1:00 PM','2:00 PM','3:00 PM','4:00 PM','5:00 PM','6:00 PM'];
    const confirm = () => {
        const eligible = canReschedule(app.status, app.reschedules, app.maxReschedules, date, new Date(), store.settings.rescheduleDeadlineDays);
        if (!eligible || date < minimum || !slot) { notify('This reschedule is not eligible or its date/time is invalid.'); return; }
        const count = store.slotBookings?.[date]?.[slot] || 0;
        if (!isSlotAvailable(count, store.settings.slotCapacity)) { notify('That slot is full. Choose another slot.'); return; }
        mutate((current) => {
            const oldDate = app.claimingDate;
            const applications = current.applications.map((item) => item.id === app.id ? { ...item, claimingDate: date, claimingTime: slot, status: 'Submitted', reschedules: item.reschedules + 1, missedReason: '' } : item);
            const slotBookings = { ...current.slotBookings, [date]: { ...current.slotBookings?.[date], [slot]: count + 1 } };
            return audit({ ...current, applications, slotBookings }, { user: app.name, role: 'Student', action: 'Application rescheduled', record: app.id, oldValue: oldDate + ' ' + app.claimingTime, newValue: date + ' ' + slot });
        }, 'New claiming schedule confirmed');
        setView('student.status');
    };
    return <div><Header eyebrow="Student" title="Reschedule claiming" action={<Badge status={app.status}/>}/><div className="grid gap-5 lg:grid-cols-[1fr_320px]"><Card className="p-5"><label className="text-sm font-semibold">Claiming date</label><input type="date" min={minimum} value={date} onChange={(e) => setDate(e.target.value)} className="mt-2 h-11 w-full rounded-lg border border-gray-300 px-3"/><div className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">{slots.map((item) => { const full = !isSlotAvailable(store.slotBookings?.[date]?.[item] || 0, store.settings.slotCapacity); return <button key={item} disabled={full} onClick={() => setSlot(item)} className={`min-h-14 rounded-lg border text-xs font-semibold ${slot === item ? 'border-cvsu-green bg-cvsu-green-50 text-cvsu-green' : 'border-gray-300'} disabled:bg-gray-100 disabled:text-gray-400`}>{item}<small className="block">{full ? 'Full' : 'Available'}</small></button>; })}</div></Card><Card className="h-fit p-5"><b>Confirmation</b><p className="mt-3">{date}</p><p className="text-cvsu-muted">{slot}</p><p className="mt-3 text-sm text-cvsu-muted">{app.maxReschedules - app.reschedules} reschedule(s) remaining</p><button onClick={confirm} className="mt-5 min-h-11 w-full rounded-lg bg-cvsu-green text-sm font-semibold text-white">Confirm reschedule</button></Card></div></div>;
}

function Notifications({ store, mutate }) {
    return <div><Header eyebrow="Student" title="Notifications"/><div className="grid gap-5 lg:grid-cols-[1fr_360px]"><div className="space-y-3">{store.notifications.map((item) => <Card key={item.id} className="p-5"><b>{item.title}</b><p className="mt-1 text-sm text-cvsu-muted">{item.body}</p><button onClick={() => mutate((current) => audit({ ...current, notifications: current.notifications.map((notice) => notice.id === item.id ? { ...notice, read: true } : notice) }, { user: 'Juan Miguel Santos', role: 'Student', action: 'Notification read', record: String(item.id), oldValue: 'Unread', newValue: 'Read' }), 'Notification marked read')} className="mt-3 min-h-11 rounded-lg border border-gray-300 px-3 text-xs font-semibold">{item.read ? 'Read' : 'Mark read'}</button></Card>)}</div><Card className="h-fit p-5"><b>Email preview</b><p className="mt-3 text-sm text-cvsu-muted">Your Cavite State University Student ID application status has been updated.</p></Card></div></div>;
}

function StaffQueue({ store, mutate, notify, setView, setReviewId }) {
    const [search,setSearch] = useState('');
    const [status,setStatus] = useState('All');
    const rows = store.applications.filter((item) => ['Submitted','Under review','Approved','Returned for correction','Rejected'].includes(item.status)).filter((item) => status === 'All' || item.status === status).filter((item) => `${item.name} ${item.studentNumber}`.toLowerCase().includes(search.toLowerCase())).sort((a,b) => `${a.claimingDate}`.localeCompare(`${b.claimingDate}`));
    return <div><Header eyebrow="ID Staff" title="Review queue"/><div className="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">{['Submitted','Under review','Approved','Returned for correction'].map((label) => <Card key={label} className="p-4"><p className="text-xs text-cvsu-muted">{label}</p><p className="mt-1 text-2xl font-bold">{rows.filter((item) => item.status === label).length}</p></Card>)}</div><Card><div className="grid gap-3 border-b border-gray-100 p-4 md:grid-cols-[1fr_180px]"><input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search name or student number" className="h-11 rounded-lg border border-gray-300 px-3 text-sm"/><select value={status} onChange={(e) => setStatus(e.target.value)} className="h-11 rounded-lg border border-gray-300 px-3 text-sm">{['All','Submitted','Under review','Approved','Returned for correction','Rejected'].map((item) => <option key={item}>{item}</option>)}</select></div><div className="overflow-x-auto"><table className="w-full min-w-[760px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-cvsu-muted"><tr><th className="px-4 py-3">Student</th><th className="px-4 py-3">Program</th><th className="px-4 py-3">Claiming</th><th className="px-4 py-3">Status</th><th className="px-4 py-3"></th></tr></thead><tbody>{rows.map((item) => <tr key={item.id} className="border-t border-gray-100"><td className="px-4 py-3"><b>{item.name}</b><p className="text-xs text-cvsu-muted">{item.studentNumber}</p></td><td className="px-4 py-3">{item.program}</td><td className="px-4 py-3">{item.claimingDate}<br/><small>{item.claimingTime}</small></td><td className="px-4 py-3"><Badge status={item.status}/></td><td className="px-4 py-3"><button onClick={() => { setReviewId(item.id); mutate((current) => item.status === 'Submitted' ? audit({ ...current, applications: current.applications.map((application) => application.id === item.id ? { ...application, status: 'Under review' } : application) }, { user: 'Ana Velasco', role: 'Staff', action: 'Application opened', record: item.id, oldValue: 'Submitted', newValue: 'Under review' }) : current, 'Application opened'); setView('staff.review'); }} className="min-h-11 rounded-lg border border-gray-300 px-3 text-xs font-semibold">Open</button></td></tr>)}</tbody></table></div></Card></div>;
}

function StaffReview({ store, mutate, notify, setView, reviewId }) {
    const app = store.applications.find((item) => item.id === reviewId) || store.applications.find((item) => item.status === 'Under review' || item.status === 'Submitted');
    const [remarks,setRemarks] = useState('');
    if (!app) return <Card className="p-8 text-cvsu-muted">No application available.</Card>;
    const decide = (status) => {
        if (status !== 'Approved' && remarks.trim().length < 10) { notify('Remarks must contain at least 10 characters.'); return; }
        if (!canTransition(app.status, status)) { notify(`${app.status} cannot change to ${status}.`); return; }
        mutate((current) => audit({ ...current, applications: current.applications.map((item) => item.id === app.id ? { ...item, status, remarks: status === 'Approved' ? '' : remarks } : item) }, { user: 'Ana Velasco', role: 'Staff', action: `Application ${status.toLowerCase()}`, record: app.id, oldValue: app.status, newValue: status }), `Application ${status.toLowerCase()}`);
        setView('staff.queue');
    };
    return <div><Header eyebrow="Staff review" title={app.name} action={<Badge status={app.status}/>}/><div className="grid gap-5 lg:grid-cols-[1fr_320px]"><div className="grid gap-5 md:grid-cols-2"><Card className="p-5"><b>Submitted photo</b><img src="/images/student-photo.png" alt="Submitted student ID photo" className="mt-3 aspect-square w-full rounded-xl object-cover"/></Card><Card className="p-5"><b>Submitted signature</b><div className="mt-3 grid h-48 place-items-center rounded-xl border border-gray-200 bg-slate-50 italic">Juan Miguel Santos</div></Card></div><Card className="h-fit p-5"><b>Decision remarks</b><textarea value={remarks} onChange={(e) => setRemarks(e.target.value)} placeholder="Minimum 10 characters" className="mt-3 min-h-28 w-full rounded-lg border border-gray-300 p-3 text-sm"/><div className="mt-3 flex flex-wrap gap-2">{['Face not clearly visible','Background is not white','Not wearing white polo','Signature unclear'].map((reason) => <button key={reason} onClick={() => setRemarks(reason)} className="min-h-11 rounded-lg border border-gray-300 px-3 text-xs font-semibold">{reason}</button>)}</div><div className="mt-4 space-y-2">{canTransition(app.status,'Approved') && <button onClick={() => decide('Approved')} className="min-h-11 w-full rounded-lg bg-cvsu-green text-sm font-semibold text-white">Approve</button>}{canTransition(app.status,'Returned for correction') && <button onClick={() => decide('Returned for correction')} className="min-h-11 w-full rounded-lg border border-orange-300 bg-orange-50 text-sm font-semibold text-orange-800">Return for correction</button>}{canTransition(app.status,'Rejected') && <button onClick={() => decide('Rejected')} className="min-h-11 w-full rounded-lg border border-red-300 bg-red-50 text-sm font-semibold text-red-700">Reject</button>}</div></Card></div></div>;
}

function StaffClaiming({ store, mutate, notify }) {
    const [lookup,setLookup] = useState('');
    const [app,setApp] = useState(store.applications.find((item) => item.status === 'Approved') || null);
    const [comparison,setComparison] = useState('');
    const [printed,setPrinted] = useState(false);
    const [signatureWanted,setSignatureWanted] = useState(false);
    const [overrideReason,setOverrideReason] = useState('');
    const find = () => {
        const found = store.applications.find((item) => item.reference === lookup || item.studentNumber === lookup);
        if (!found) { notify('No application found.'); setApp(null); return; }
        setApp(found); notify(found.status === 'Approved' ? 'Approved application found.' : `Application is ${found.status}.`);
    };
    const claim = () => {
        const override = app.claimingDate !== today();
        if (!canClaim(comparison, override, overrideReason)) { notify(override ? 'Photo must match and an override reason is required.' : 'Photo must match before claiming.'); return; }
        mutate((current) => {
            const next = audit({ ...current, applications: current.applications.map((item) => item.id === app.id ? { ...item, status: 'Claimed' } : item) }, { user: 'Ana Velasco', role: 'Staff', action: 'Application claimed', record: app.id, oldValue: 'Approved', newValue: 'Claimed' });
            return override ? audit(next, { user: 'Ana Velasco', role: 'Staff', action: 'Claiming date override', record: app.id, oldValue: app.claimingDate, newValue: today + ': ' + overrideReason }) : next;
        }, 'ID marked as claimed');
    };
    return <div><Header eyebrow="Claiming" title="Student lookup"/><Card className="mb-5 p-4"><div className="flex flex-col gap-3 sm:flex-row"><input value={lookup} onChange={(e) => setLookup(e.target.value)} placeholder="Reference number or student number" className="h-11 flex-1 rounded-lg border border-gray-300 px-3 text-sm"/><button onClick={find} className="min-h-11 rounded-lg bg-cvsu-green px-5 text-sm font-semibold text-white">Look up</button><button onClick={() => notify('QR scan is mocked')} className="min-h-11 rounded-lg border border-gray-300 px-4 text-sm font-semibold">Scan QR</button></div></Card>{!app ? <Card className="p-8 text-center text-cvsu-muted">Enter a reference or student number.</Card> : app.status !== 'Approved' ? <Card className="p-5 text-red-700">Only Approved applications can continue to claiming.</Card> : <Card className="p-5 lg:p-7"><div className="flex justify-between"><div><b>{app.name}</b><p className="text-sm text-cvsu-muted">{app.studentNumber} · {app.claimingDate} · {app.claimingTime}</p></div><Badge status={app.status}/></div>{app.claimingDate !== today() && <Card className="mt-5 border-amber-200 bg-amber-50 p-4"><b className="text-amber-900">Warning: not today’s claiming date</b><label className="mt-3 block text-sm font-semibold">Override reason<input value={overrideReason} onChange={(e) => setOverrideReason(e.target.value)} className="mt-2 h-11 w-full rounded-lg border border-gray-300 px-3"/></label></Card>}<div className="mt-5 grid gap-4 md:grid-cols-2"><Card className="p-4"><b>1. Compare student with approved photo</b><div className="mt-3 flex gap-3"><button onClick={() => setComparison('match')} className={`min-h-11 flex-1 rounded-lg border text-sm font-semibold ${comparison === 'match' ? 'border-cvsu-green bg-cvsu-green-50 text-cvsu-green' : 'border-gray-300'}`}>Photo matches</button><button onClick={() => setComparison('mismatch')} className={`min-h-11 flex-1 rounded-lg border text-sm font-semibold ${comparison === 'mismatch' ? 'border-red-300 bg-red-50 text-red-700' : 'border-gray-300'}`}>Does not match</button></div></Card>{comparison === 'mismatch' && <Card className="p-4"><b>2. Counter fallback: retake photo</b><button onClick={() => { mutate((current) => audit(current, { user: 'Ana Velasco', role: 'Staff', action: 'Face-to-face photo retake', record: app.id, oldValue: 'Submitted photo', newValue: 'Replacement photo' }), 'Replacement photo captured'); setComparison('match'); }} className="mt-3 min-h-11 w-full rounded-lg border border-gray-300 text-sm font-semibold">Open counter camera placeholder</button></Card>}</div><label className="mt-5 flex gap-3"><input type="checkbox" checked={signatureWanted} onChange={(e) => setSignatureWanted(e.target.checked)} className="mt-1 h-5 w-5"/><span className="text-sm font-semibold">Student wants a different signature</span></label>{signatureWanted && <Card className="mt-3 p-4"><SignaturePad label="Counter fallback signature pad" onCapture={() => mutate((current) => audit(current, { user: 'Ana Velasco', role: 'Staff', action: 'Face-to-face signature captured', record: app.id, oldValue: 'Submitted signature', newValue: 'Counter signature' }), 'Counter signature captured')}/></Card>}<div className="mt-6 grid gap-3 border-t border-gray-100 pt-5 sm:grid-cols-2"><button disabled={comparison !== 'match'} onClick={() => { mutate((current) => audit(current, { user: 'Ana Velasco', role: 'Staff', action: 'Sent to printing', record: app.id, oldValue: 'Approved', newValue: 'Printing' }), 'Mock print job sent'); setPrinted(true); }} className="min-h-11 rounded-lg border border-cvsu-green text-sm font-semibold text-cvsu-green disabled:opacity-40">Send to printing</button><button disabled={!printed || comparison !== 'match'} onClick={claim} className="min-h-11 rounded-lg bg-cvsu-green text-sm font-semibold text-white disabled:opacity-40">Mark as claimed</button></div></Card>}</div>;
}

function Missed({ store, mutate, notify }) {
    const rows = store.applications.filter((item) => item.status === 'Missed');
    return <div><Header eyebrow="Staff" title="Missed schedules"/>{rows.length ? <Card><table className="w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-cvsu-muted"><tr><th className="px-4 py-3">Student</th><th className="px-4 py-3">Reason</th><th className="px-4 py-3">Reschedules</th><th className="px-4 py-3"></th></tr></thead><tbody>{rows.map((item) => <tr key={item.id} className="border-t border-gray-100"><td className="px-4 py-3"><b>{item.name}</b><p className="text-xs text-cvsu-muted">{item.studentNumber}</p></td><td className="px-4 py-3">{item.missedReason}</td><td className="px-4 py-3">{item.maxReschedules - item.reschedules} remaining</td><td className="px-4 py-3"><button onClick={() => notify(`Reschedule flow for ${item.name}`)} disabled={item.reschedules >= item.maxReschedules} className="min-h-11 rounded-lg border border-gray-300 px-3 text-xs font-semibold disabled:opacity-40">Reschedule</button></td></tr>)}</tbody></table></Card> : <Card className="p-8 text-center text-cvsu-muted">No missed schedules.</Card>}</div>;
}

function Summary({ store }) {
    const counts = [
        ['Scheduled', store.applications.filter((item) => item.claimingDate === today()).length],
        ['Claimed', store.applications.filter((item) => item.status === 'Claimed').length],
        ['Missed', store.applications.filter((item) => item.status === 'Missed').length],
        ['Remaining', 180],
    ];
    return <div><Header eyebrow="Staff" title="Today's summary"/><div className="grid grid-cols-2 gap-4 lg:grid-cols-4">{counts.map(([label,count]) => <Card key={label} className="p-5"><p className="text-sm text-cvsu-muted">{label}</p><p className="mt-2 text-3xl font-bold">{count}</p></Card>)}</div></div>;
}

function AdminDashboard({ store, setView }) {
    const counts = store.applications.reduce((result,item) => ({ ...result, [item.status]: (result[item.status] || 0) + 1 }), {});
    return <div><Header eyebrow="Administrator" title="System dashboard"/><div className="grid grid-cols-2 gap-4 lg:grid-cols-4">{['Draft','Submitted','Under review','Approved','Returned for correction','Rejected','Claimed','Missed'].map((status) => <Card key={status} className="p-4"><p className="text-xs text-cvsu-muted">{status}</p><p className="mt-2 text-2xl font-bold">{counts[status] || 0}</p></Card>)}</div><div className="mt-5 grid gap-5 lg:grid-cols-2"><Card className="p-5"><b>Today's capacity</b><p className="mt-3 text-3xl font-bold">42 <small className="text-base font-normal text-cvsu-muted">of 180</small></p></Card><Card className="p-5"><b>Student records</b><p className="mt-2 text-sm text-cvsu-muted">12 fictional records · Last updated 2026-12-03</p><button onClick={() => setView('admin.import')} className="mt-4 min-h-11 rounded-lg border border-gray-300 px-4 text-sm font-semibold">Import CSV</button></Card></div></div>;
}

function AdminUsers({ store, mutate }) {
    const [editing,setEditing] = useState(null);
    const save = (event) => {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        const name = form.get('name');
        const role = form.get('role');
        mutate((current) => {
            const users = editing ? current.users.map((item) => item.id === editing.id ? { ...item, name, role } : item) : [...current.users, { id: Date.now(), name, role, account: `user.${current.users.length + 1}`, active: true }];
            return audit({ ...current, users }, { user: 'Liza Mendoza', role: 'Administrator', action: editing ? 'User updated' : 'User created', record: editing?.account || name, oldValue: editing?.role || 'No account', newValue: role });
        }, editing ? 'User updated' : 'User created');
        setEditing(null);
    };
    return <div><Header eyebrow="Administrator" title="Users and roles"/><Card><table className="w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-cvsu-muted"><tr><th className="px-4 py-3">User</th><th className="px-4 py-3">Account</th><th className="px-4 py-3">Role</th><th className="px-4 py-3">Status</th><th className="px-4 py-3"></th></tr></thead><tbody>{store.users.map((user) => <tr key={user.id} className="border-t border-gray-100"><td className="px-4 py-3 font-semibold">{user.name}</td><td className="px-4 py-3">{user.account}</td><td className="px-4 py-3">{user.role}</td><td className="px-4 py-3">{user.active ? 'Active' : 'Deactivated'}</td><td className="px-4 py-3"><button onClick={() => setEditing(user)} className="min-h-11 rounded-lg border border-gray-300 px-3 text-xs font-semibold">Edit</button></td></tr>)}</tbody></table><form onSubmit={save} className="grid gap-3 border-t border-gray-100 p-4 md:grid-cols-[1fr_180px_auto]"><input name="name" required defaultValue={editing?.name || ''} placeholder="User name" className="h-11 rounded-lg border border-gray-300 px-3 text-sm"/><select name="role" defaultValue={editing?.role || 'Student'} className="h-11 rounded-lg border border-gray-300 px-3 text-sm"><option>Student</option><option>Staff</option><option>Administrator</option></select><button className="min-h-11 rounded-lg bg-cvsu-green px-4 text-sm font-semibold text-white">{editing ? 'Save changes' : 'Add user'}</button></form></Card></div>;
}

function AdminSettings({ store, mutate }) {
    const [draft,setDraft] = useState(store.settings);
    const save = (event) => {
        event.preventDefault();
        mutate((current) => audit({ ...current, settings: draft }, { user: 'Liza Mendoza', role: 'Administrator', action: 'Settings changed', record: 'System settings', oldValue: JSON.stringify(current.settings), newValue: JSON.stringify(draft) }), 'Settings saved');
    };
    const fields = [['minimumLeadDays','Minimum days ahead'],['dailyCapacity','Daily capacity'],['slotCapacity','Hourly slot capacity'],['rescheduleLimit','Reschedule limit'],['rescheduleDeadlineDays','Reschedule deadline days']];
    return <div><Header eyebrow="Administrator" title="System settings"/><form onSubmit={save}><Card className="grid gap-5 p-5 md:grid-cols-2 lg:grid-cols-3">{fields.map(([key,label]) => <label key={key}><b className="mb-2 block text-sm">{label}</b><input type="number" value={draft[key]} onChange={(e) => setDraft({ ...draft, [key]: Number(e.target.value) })} className="h-11 w-full rounded-lg border border-gray-300 px-3"/></label>)}<label className="md:col-span-2 lg:col-span-3"><b className="mb-2 block text-sm">Photo prompt</b><textarea value={draft.photoPrompt} onChange={(e) => setDraft({ ...draft, photoPrompt: e.target.value })} className="min-h-24 w-full rounded-lg border border-gray-300 p-3 text-sm"/></label></Card><button className="mt-5 min-h-11 rounded-lg bg-cvsu-green px-5 text-sm font-semibold text-white">Save settings</button></form></div>;
}

function AdminImport({ store, mutate }) {
    const [preview,setPreview] = useState(false);
    const [summary,setSummary] = useState(null);
    return <div><Header eyebrow="Administrator" title="Import student records"/><div className="grid gap-5 lg:grid-cols-[1fr_320px]"><Card className="p-5"><input type="file" accept=".csv,text/csv" onChange={() => setPreview(true)} className="block w-full rounded-lg border border-dashed p-5"/>{preview && <><div className="mt-5 rounded-lg bg-cvsu-green-50 p-3 text-sm text-cvsu-green">Required columns found · 1 row skipped</div><table className="mt-5 w-full text-left text-sm"><thead className="bg-slate-50 text-xs uppercase"><tr><th className="px-3 py-2">Student number</th><th className="px-3 py-2">Name</th><th className="px-3 py-2">Program</th></tr></thead><tbody><tr className="border-t"><td className="px-3 py-3">2021-0013</td><td className="px-3 py-3">Andrea Nicole Cruz</td><td className="px-3 py-3">BSIT</td></tr><tr className="border-t text-red-700"><td className="px-3 py-3">Missing</td><td className="px-3 py-3">Invalid Row</td><td className="px-3 py-3">BSBA</td></tr></tbody></table><div className="mt-5 flex gap-3"><button onClick={() => { mutate((current) => audit(current, { user: 'Liza Mendoza', role: 'Administrator', action: 'CSV import completed', record: 'student_records.csv', oldValue: '12 records', newValue: '13 records' }), 'Valid rows imported'); setSummary({ imported: 1, updated: 0, skipped: 1 }); }} className="min-h-11 rounded-lg bg-cvsu-green px-5 text-sm font-semibold text-white">Import valid rows</button><button onClick={() => setPreview(false)} className="min-h-11 rounded-lg border border-gray-300 px-5 text-sm font-semibold">Cancel</button></div></>}</Card><Card className="h-fit p-5"><b>Import summary</b>{summary ? <p className="mt-3 text-sm">{summary.imported} imported · {summary.updated} updated · {summary.skipped} skipped</p> : <p className="mt-3 text-sm text-cvsu-muted">No import run yet.</p>}<b className="mt-6 block">History</b><p className="mt-2 text-sm">2026-12-03 · 12 records</p></Card></div></div>;
}

function AdminReports({ store }) {
    const counts = store.applications.reduce((result,item) => ({ ...result, [item.status]: (result[item.status] || 0) + 1 }), {});
    return <div><Header eyebrow="Administrator" title="Reports"/><div className="grid gap-5 lg:grid-cols-2"><Card className="p-5"><b>Applications by status</b><div className="mt-5 space-y-3">{Object.entries(counts).map(([status,count]) => <div key={status}><div className="flex justify-between text-sm"><span>{status}</span><b>{count}</b></div><div className="mt-1 h-2 rounded-full bg-gray-100"><div className="h-full rounded-full bg-cvsu-green" style={{ width: `${count * 25}%` }}/></div></div>)}</div></Card><Card className="p-5"><b>Operational metrics</b><div className="mt-5 grid grid-cols-2 gap-3">{[['Average review','1.4 days'],['Retakes','3'],['Reschedules','7'],['Capacity','42 / 180']].map(([label,value]) => <div key={label} className="rounded-xl bg-slate-50 p-4"><p className="text-xs text-cvsu-muted">{label}</p><b className="mt-2 block text-xl">{value}</b></div>)}</div></Card></div></div>;
}

function AdminAudit({ store }) {
    const [search,setSearch] = useState('');
    const [role,setRole] = useState('All');
    const rows = store.audit.filter((item) => (role === 'All' || item.role === role) && `${item.user} ${item.action} ${item.record}`.toLowerCase().includes(search.toLowerCase()));
    return <div><Header eyebrow="Administrator" title="Audit log"/><Card><div className="grid gap-3 border-b border-gray-100 p-4 md:grid-cols-[1fr_180px]"><input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search audit log" className="h-11 rounded-lg border border-gray-300 px-3 text-sm"/><select value={role} onChange={(e) => setRole(e.target.value)} className="h-11 rounded-lg border border-gray-300 px-3 text-sm"><option>All</option><option>Student</option><option>Staff</option><option>Administrator</option></select></div><div className="overflow-x-auto"><table className="w-full min-w-[900px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-cvsu-muted"><tr><th className="px-4 py-3">Time</th><th className="px-4 py-3">User</th><th className="px-4 py-3">Role</th><th className="px-4 py-3">Action</th><th className="px-4 py-3">Record</th><th className="px-4 py-3">Old → New</th></tr></thead><tbody>{rows.map((item) => <tr key={item.id} className="border-t border-gray-100"><td className="px-4 py-3 text-xs">{item.time}</td><td className="px-4 py-3 font-semibold">{item.user}</td><td className="px-4 py-3">{item.role}</td><td className="px-4 py-3">{item.action}</td><td className="px-4 py-3">{item.record}</td><td className="px-4 py-3 text-xs text-cvsu-muted">{item.oldValue || '—'} → {item.newValue || '—'}</td></tr>)}</tbody></table></div></Card></div>;
}

const root = document.getElementById('prototype-root');
if (root) createRoot(root).render(<React.StrictMode><App/></React.StrictMode>);
