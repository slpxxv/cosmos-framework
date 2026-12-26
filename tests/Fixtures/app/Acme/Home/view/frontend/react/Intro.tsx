interface Props {
    site_name: string;
    admin_url: string;
    text: string;
    admin_label: string;
    reports: { url: string; label: string }[];
}

export default function Intro({ site_name, admin_url, text, admin_label, reports }: Props) {
    return (
        <section className="intro">
            <h1>{site_name}</h1>
            <p>{text}</p>
            <p>
                <a href={admin_url}>{admin_label} →</a>
            </p>
            {reports.length > 0 && (
                <ul>
                    {reports.map((report) => (
                        <li key={report.url}>
                            <a href={report.url}>{report.label}</a>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
