import React from 'react';
import Icon from '../Icon.jsx';

export default function HomePage({ logo, studentUrl, registerUrl, teacherUrl, adminUrl, iconSprite }) {
    return (
        <div className="emc-home">
            <img className="emc-home-logo" src={logo} alt="Early Mercy College crest" />
            <p className="emc-eyebrow">The Sure Mercies of David</p>
            <h1>Early Mercy College</h1>
            <p className="emc-home-intro">Computer-Based Test and student records portal</p>
            <a className="emc-primary-action" href={studentUrl}><Icon name="log-in" sprite={iconSprite} />Student login</a>
            {registerUrl && <a className="emc-secondary-action" href={registerUrl}><Icon name="user-plus" sprite={iconSprite} />New student? Register</a>}
            <p className="emc-home-help">Use a phone or computer connected to the school Wi-Fi. Register once, then use your Login ID for exams.</p>
            <nav className="emc-staff-links" aria-label="Staff access">
                <a className="emc-icon-label" href={teacherUrl}><Icon name="book-open" sprite={iconSprite} />Teacher login</a>
                <a className="emc-icon-label" href={adminUrl}><Icon name="users" sprite={iconSprite} />Administrator login</a>
            </nav>
        </div>
    );
}
