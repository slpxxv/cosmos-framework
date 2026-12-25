interface Props {
    image: {
        src: string;
        srcset: string;
        sizes: string;
        width: number;
        height: number;
        alt: string;
        lazy: boolean;
    } | null;
}

export default function Image({ image }: Props) {
    if (!image) return null;

    return (
        <img
            src={image.src}
            srcSet={image.srcset}
            sizes={image.sizes}
            width={image.width}
            height={image.height}
            alt={image.alt}
            loading={image.lazy ? 'lazy' : 'eager'}
            style={{ maxWidth: '100%', height: 'auto' }}
        />
    );
}
