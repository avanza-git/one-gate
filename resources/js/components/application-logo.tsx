import { AppWindow } from 'lucide-react';

export default function ApplicationLogo({ src }: { src: string | null }) {
    return src ? (
        <img src={src} alt="" className="size-10 rounded-md object-contain" />
    ) : (
        <div className="flex size-10 items-center justify-center rounded-md bg-muted">
            <AppWindow className="size-5 text-muted-foreground" />
        </div>
    );
}
