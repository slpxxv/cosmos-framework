export default function Footer({ site_name }: { site_name: string }) {
    return (
        <p className="footer__copy">
            &copy; {new Date().getFullYear()} {site_name}
        </p>
    );
}
