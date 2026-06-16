import { execSync } from 'child_process';

export default async function globalSetup() {
    execSync('vendor/bin/sail artisan db:seed --class=PlaywrightSeeder', {
        stdio: 'inherit',
        cwd: process.cwd(),
    });
}
