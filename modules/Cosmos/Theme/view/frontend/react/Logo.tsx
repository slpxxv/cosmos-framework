import { Link } from '@inertiajs/react';

export default function Logo({ site_name }: { site_name: string }) {
    return (
        <Link className="logo" href="/">
            {site_name}
        </Link>
    );
}
