/**
 * Resolve user avatar URL for both local storage paths and external URLs.
 */
export function getAvatarUrl(avatar, name = 'User', size = null) {
    if (avatar) {
        if (avatar.startsWith('http://') || avatar.startsWith('https://')) {
            return avatar;
        }
        return `/storage/${avatar}`;
    }

    const encodedName = encodeURIComponent(name || 'User');
    const sizeParam = size ? `&size=${size}` : '';
    return `https://ui-avatars.com/api/?name=${encodedName}&background=random${sizeParam}`;
}
