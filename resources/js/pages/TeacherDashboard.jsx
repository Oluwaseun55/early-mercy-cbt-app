import React, { useEffect } from 'react';
import Icon from '../Icon.jsx';

function PageHeading({ title, description, iconSprite }) {
    return (
        <header className="emc-page-heading">
            <p className="emc-eyebrow">Teacher workspace</p>
            <h1 className="emc-page-title"><Icon name="book-open" sprite={iconSprite} />{title}</h1>
            <p>{description}</p>
        </header>
    );
}

export default function TeacherDashboard({ name, term, locked, sheets, classes, iconSprite }) {
    useEffect(() => {
        const timer = window.setInterval(() => window.location.reload(), 30000);
        return () => window.clearInterval(timer);
    }, []);
    return (
        <div className="emc-dashboard">
            <PageHeading title={`Welcome, ${name}`} description="Open a mark sheet or continue to your class reports." iconSprite={iconSprite} />
            <section className="emc-term-banner" aria-label="Current academic term">
                <div>
                    <span className="emc-eyebrow">Current term</span>
                    <strong>{term || 'Not set'}</strong>
                </div>
                {locked && <span className="emc-lock-badge"><Icon name="lock" sprite={iconSprite} /> Marks locked</span>}
                {!term && <span className="emc-term-help">Ask the administrator to set a current term.</span>}
            </section>
            <section className="emc-link-section" aria-labelledby="mark-sheets-heading">
                <h2 className="emc-section-title" id="mark-sheets-heading"><Icon name="clipboard-list" sprite={iconSprite} />My mark sheets</h2>
                {sheets.length ? (
                    <ul className="emc-card-link-grid">
                        {sheets.map((sheet) => (
                            <li key={sheet.href}>
                                <a href={sheet.href}>
                                    <span className="emc-card-kicker">{sheet.className}</span>
                                    <strong>{sheet.subject}</strong>
                                    <span className="emc-card-kicker">
                                        {sheet.readyAttemptCount
                                            ? `${sheet.readyAttemptCount} CBT ${sheet.readyAttemptCount === 1 ? 'mark' : 'marks'} ready`
                                            : 'No completed CBT marks yet'}
                                    </span>
                                    <span className="emc-card-link">Open mark sheet <Icon name="arrow-right" sprite={iconSprite} /></span>
                                </a>
                            </li>
                        ))}
                    </ul>
                ) : <p className="emc-empty-state">No class or subject is assigned to you yet.</p>}
            </section>
            {classes.length > 0 && (
                <section className="emc-link-section" aria-labelledby="class-teacher-heading">
                    <h2 className="emc-section-title" id="class-teacher-heading"><Icon name="school" sprite={iconSprite} />Class teacher tools</h2>
                    <ul className="emc-card-link-grid">
                        {classes.map((schoolClass) => (
                            <li key={schoolClass.id}>
                                <a href={schoolClass.resultsUrl}>
                                    <span className="emc-card-kicker">Class results and report cards</span>
                                    <strong>{schoolClass.label}</strong>
                                    <span className="emc-card-kicker">{schoolClass.studentCount} {schoolClass.studentCount === 1 ? 'student' : 'students'}</span>
                                    <span className="emc-card-link">View results <Icon name="arrow-right" sprite={iconSprite} /></span>
                                </a>
                                <a className="emc-inline-link emc-icon-label" href={schoolClass.studentsUrl}><Icon name="users" sprite={iconSprite} />Manage student logins</a>
                                <a className="emc-inline-link emc-icon-label" href={schoolClass.remarksUrl}><Icon name="clipboard-list" sprite={iconSprite} />Attendance and comments</a>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}
