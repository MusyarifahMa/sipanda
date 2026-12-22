
import {
    createIcons,
    Activity,
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUp,
    Bell,
    Calendar,
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    CircleAlert,
    CircleCheck,
    CircleHelp,
    CircleX,
    Clock,
    Download,
    Ellipsis,
    Eye,
    EyeOff,
    File,
    FileCheck,
    FileText,
    Files,
    Filter,
    Folder,
    FolderOpen,
    History,
    Info,
    LayoutDashboard,
    Lock,
    LogOut,
    Mail,
    Menu,
    Paperclip,
    Pencil,
    Plus,
    RefreshCw,
    Search,
    Send,
    Settings,
    ShieldCheck,
    Trash2,
    TriangleAlert,
    Upload,
    User,
    UserRound,
    Users,
    X,
} from 'lucide';

/*
|--------------------------------------------------------------------------
| SIPANDA Icon Registry
|--------------------------------------------------------------------------
|
| Register only the Lucide icons required by the application.
| Named imports allow Vite to optimize the production bundle.
|
*/

const icons = {
    Activity,
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUp,
    Bell,
    Calendar,
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    CircleAlert,
    CircleCheck,
    CircleHelp,
    CircleX,
    Clock,
    Download,
    Ellipsis,
    Eye,
    EyeOff,
    File,
    FileCheck,
    FileText,
    Files,
    Filter,
    Folder,
    FolderOpen,
    History,
    Info,
    LayoutDashboard,
    Lock,
    LogOut,
    Mail,
    Menu,
    Paperclip,
    Pencil,
    Plus,
    RefreshCw,
    Search,
    Send,
    Settings,
    ShieldCheck,
    Trash2,
    TriangleAlert,
    Upload,
    User,
    UserRound,
    Users,
    X,
};

/*
|--------------------------------------------------------------------------
| Icon Initialization
|--------------------------------------------------------------------------
|
| Replace elements containing data-lucide attributes with SVG icons.
| Icons inherit their color from the surrounding element.
|
*/

export function initializeIcons() {
    createIcons({
        icons,
        attrs: {
            'stroke-width': 2,
            'aria-hidden': 'true',
            focusable: 'false',
        },
    });
}
