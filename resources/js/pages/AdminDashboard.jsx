import React from 'react';
import Icon from '../Icon.jsx';

function PageHeading({ eyebrow, title, description, iconSprite }) {
    return (
        <header className="emc-page-heading">
            <p className="emc-eyebrow">{eyebrow}</p>
            <h1 className="emc-page-title"><Icon name="school" sprite={iconSprite} />{title}</h1>
            <p>{description}</p>
        </header>
    );
}

export default function AdminDashboard({ stats, sections, iconSprite }) {
    return (
        <div className="emc-dashboard">
            <PageHeading
                eyebrow="Administration"
                title="Welcome to your dashboard"
                description="Manage the school, examinations and student reports from one place."
                iconSprite={iconSprite}
            />
            <section aria-label="School overview" className="emc-stat-grid">
                {stats.map((stat) => (
                    <a className="emc-stat-card" href={stat.href} key={stat.label}>
                        <span className="emc-stat-icon"><Icon name={stat.icon} sprite={iconSprite} /></span>
                        <span>{stat.label}</span>
                        <strong>{stat.value}</strong>
                        <span className="emc-stat-link">Manage {stat.label.toLowerCase()} <Icon name="arrow-right" sprite={iconSprite} /></span>
                    </a>
                ))}
            </section>
            <div className="emc-section-grid">
                {sections.map((section) => (
                    <section className="emc-link-section" key={section.title} aria-labelledby={`section-${section.key}`}>
                        <h2 className="emc-section-title" id={`section-${section.key}`}><Icon name={section.icon} sprite={iconSprite} />{section.title}</h2>
                        <ul>
                            {section.links.map((link) => (
                                <li key={link.label}>
                                    <a href={link.href}>
                                        <span className="emc-dashboard-link-label"><Icon name={link.icon} sprite={iconSprite} />{link.label}</span>
                                        <Icon name="arrow-right" sprite={iconSprite} />
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}
            </div>
        </div>
    );
}
